<?php

namespace App\Services\Translation;

use App\Models\Translation;
use App\Models\TranslationRequest;
use App\Models\TranslationRevision;
use App\Models\TranslationSource;
use App\Models\TranslationSuggestion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Does one piece of queued translation work (spec 2.7):
 * reuse history, then memory, and only then ask the translator; check the
 * result; publish it if nothing is published yet, otherwise suggest it.
 */
class TranslationWorker
{
    public function __construct(
        private readonly TranslationManager $manager,
        private readonly TranslationMemoryService $memory,
        private readonly TranslationValidator $validator,
        private readonly TranslationGlossary $glossary,
    ) {
    }

    /** @return string what happened, for logs and tests */
    public function process(int $requestId): string
    {
        $token = $this->claim($requestId);

        if ($token === null) {
            return 'skipped';
        }

        $request = TranslationRequest::query()->with('source')->findOrFail($requestId);

        // One tracking ID for this piece of work, kept across all its tries (API standard item 33).
        if ($request->correlation_id === null) {
            $request->forceFill(['correlation_id' => (string) Str::uuid()])->saveQuietly();
        }
        $source = $request->source;

        if (! $source || ! $source->active) {
            return $this->finish($request, $token, TranslationRequest::CANCELLED, null, null, 'The English field is empty, hidden or deleted.');
        }

        if ($source->source_version !== $request->source_version) {
            return $this->finish($request, $token, TranslationRequest::SUPERSEDED, null, null, 'The English changed again before this ran.');
        }

        $published = Translation::query()->where('source_id', $source->id)->where('locale', $request->locale)->first();

        if (! $request->force && $published && $published->isCurrentFor($source)) {
            return $this->finish($request, $token, TranslationRequest::COMPLETED, 'unchanged', null);
        }

        $memoryKey = $this->memory->key($source, $request->locale);
        $candidate = null;
        $origin = null;
        $usage = null;

        if (! $request->force) {
            [$candidate, $origin] = $this->fromHistory($source, $request->locale);

            // Saved memory that changes a glossary word is not reused; it is translated again.
            if ($candidate === null && ($saved = $this->memory->find($memoryKey))
                && $this->glossary->missing($source->source_text, (string) $saved->value) === []) {
                $this->memory->markUsed($saved);
                [$candidate, $origin] = [$saved->value, 'memory'];
            }
        }

        if ($candidate === null) {
            try {
                [$candidate, $origin, $usage] = $this->generate($request, $source, $memoryKey);
            } catch (TranslationProviderException $e) {
                return $this->fail($request, $token, $e);
            } catch (Throwable $e) {
                Log::warning('Translation request ' . $request->id . ' failed: ' . $e::class);

                return $this->fail($request, $token, new TranslationProviderException('Unexpected error: ' . Str::limit($e->getMessage(), 200), category: 'unexpected'));
            }
        }

        return $this->publishOrSuggest($request, $token, $source, $candidate, $origin, $memoryKey, $usage);
    }

    /** Takes the request for this worker. Null when another worker has it, or it is not due. */
    private function claim(int $requestId): ?string
    {
        $token = Str::random(40);
        $now = now();

        $claimed = TranslationRequest::query()
            ->whereKey($requestId)
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('status', TranslationRequest::PENDING)
                    ->where(fn ($q) => $q->whereNull('next_retry_at')->orWhere('next_retry_at', '<=', $now)))
                ->orWhere(fn ($q) => $q->where('status', TranslationRequest::PROCESSING)->where('lease_expires_at', '<', $now)))
            ->update([
                'status' => TranslationRequest::PROCESSING,
                'lease_token' => $token,
                'lease_expires_at' => $now->copy()->addSeconds((int) config('translation.lease_seconds', 120)),
                'attempts' => DB::raw('attempts + 1'),
                'updated_at' => $now,
            ]);

        return $claimed === 1 ? $token : null;
    }

    /**
     * An earlier published text for this exact English (e.g. the English was
     * changed and then changed back).
     *
     * @return array{0:?string,1:?string}
     */
    private function fromHistory(TranslationSource $source, string $locale): array
    {
        $revision = TranslationRevision::query()
            ->whereHas('translation', fn ($q) => $q->where('source_id', $source->id)->where('locale', $locale))
            ->where('source_hash', $source->source_hash)
            ->when(config('translation.driver') !== 'fake', fn ($q) => $q->where('origin', '!=', 'fake'))
            ->orderByDesc('revision')
            ->first();

        return $revision ? [$revision->value, 'history'] : [null, null];
    }

    /**
     * Asks the translator, under a lock per memory key so two workers never
     * pay for the same text. No database transaction is open during the call.
     *
     * @return array{0:string,1:string,2:?array}
     */
    private function generate(TranslationRequest $request, TranslationSource $source, string $memoryKey): array
    {
        $lock = Cache::lock('translation-memory:' . $memoryKey, (int) config('translation.lease_seconds', 120));

        if (! $lock->block(15)) {
            throw new TranslationProviderException('Another worker is translating the same text. Will try again.', true, 30, 'busy', deferred: true);
        }

        try {
            if (! $request->force && ($saved = $this->memory->find($memoryKey))
                && $this->glossary->missing($source->source_text, (string) $saved->value) === []) {
                $this->memory->markUsed($saved);

                return [$saved->value, 'memory', null];
            }

            $items = [[
                'id' => 's' . $source->id,
                'text' => $source->source_text,
                'context' => $source->context_key,
                'format' => $source->content_format,
            ]];
            $context = [
                'glossary' => $this->glossary->terms(),
                'correlation_id' => $request->correlation_id,
                'reference' => 'translation_request:' . $request->id . ' (' . $request->locale . ')',
            ];
            $sourceLocale = config('translation.source_locale', 'en');

            try {
                $result = $this->manager->provider()->translate($items, $sourceLocale, $request->locale, $context);
            } catch (TranslationProviderException $e) {
                // Main translator unavailable: try the backup, if one is set up.
                // Its result goes through exactly the same checks below.
                $fallback = TranslationManager::shouldUseFallback($e) ? $this->manager->fallbackProvider() : null;

                if ($fallback === null) {
                    throw $e;
                }

                Log::warning('[Translation] Main translator unavailable (' . $e->category . '), using the backup "' . $fallback->name() . '".', ['request_id' => $request->id]);

                try {
                    $result = $fallback->translate($items, $sourceLocale, $request->locale, $context);
                } catch (TranslationProviderException $backup) {
                    throw new TranslationProviderException(
                        'Main translator: ' . $e->getMessage() . ' Backup "' . $fallback->name() . '": ' . $backup->getMessage(),
                        $e->temporary || $backup->temporary,
                        $e->retryAfterSeconds ?? $backup->retryAfterSeconds,
                        $e->category,
                        $e->deferred && $backup->deferred,
                        $e->correlationId,
                    );
                }
            }

            $value = $result['items']['s' . $source->id] ?? null;

            if (! is_string($value) || count($result['items']) !== 1) {
                throw new TranslationProviderException('The translator did not return the requested item.', category: 'invalid_response');
            }

            $value = str_replace(["\r\n", "\r"], "\n", trim($value));
            $problems = $this->validator->problems($source->source_text, $value, $source->content_format, $request->locale);

            foreach ($this->glossary->missing($source->source_text, $value) as $term) {
                $problems[] = 'It must keep the glossary word "' . $term . '" exactly as written.';
            }

            if ($problems !== []) {
                throw new TranslationProviderException('The translation was rejected: ' . implode(' ', $problems), category: 'rejected');
            }

            $origin = $result['provider'] === 'fake' ? 'fake' : 'ai';

            $saved = $this->memory->find($memoryKey);

            if ($saved && $this->glossary->missing($source->source_text, (string) $saved->value) !== []) {
                // The saved entry changed a glossary word: the new, correct one replaces it.
                $saved->forceFill(['value' => $value, 'provider' => $result['provider'], 'model' => $result['model'] ?? null, 'origin' => $result['provider'] === 'fake' ? 'fake' : 'ai'])->save();
            } elseif (! $request->force || ! $saved) {
                // A forced fresh translation never replaces the saved memory entry.
                $this->memory->remember($source, $request->locale, $value, $result['provider'], $result['model'] ?? null, [
                    'request_id' => $request->id,
                    'source_id' => $source->id,
                    'source_version' => $source->source_version,
                ]);
            }

            return [$value, $origin, $result['usage'] ?? null];
        } finally {
            $lock->release();
        }
    }

    private function publishOrSuggest(TranslationRequest $request, string $token, TranslationSource $source, string $value, string $origin, string $memoryKey, ?array $usage): string
    {
        return DB::transaction(function () use ($request, $token, $source, $value, $origin, $memoryKey, $usage): string {
            $source = TranslationSource::query()->lockForUpdate()->findOrFail($source->id);
            $fresh = TranslationRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($fresh->lease_token !== $token || $fresh->status !== TranslationRequest::PROCESSING) {
                return 'lost-lease';
            }

            if ($source->source_version !== $fresh->source_version || ! $source->active) {
                $this->close($fresh, TranslationRequest::SUPERSEDED, null, $origin, $memoryKey, $usage);

                return 'superseded';
            }

            $published = Translation::query()
                ->where('source_id', $source->id)
                ->where('locale', $fresh->locale)
                ->lockForUpdate()
                ->first();

            if (! $published) {
                $translation = Translation::query()->create([
                    'source_id' => $source->id,
                    'locale' => $fresh->locale,
                    'value' => $value,
                    'source_hash' => $source->source_hash,
                    'source_version' => $source->source_version,
                    'source_text' => $source->source_text,
                    'revision' => 1,
                    'origin' => $origin,
                    'published_at' => now(),
                ]);
                TranslationRevision::query()->create([
                    'translation_id' => $translation->id,
                    'revision' => 1,
                    'value' => $value,
                    'source_hash' => $source->source_hash,
                    'source_version' => $source->source_version,
                    'source_text' => $source->source_text,
                    'origin' => $origin,
                ]);
                $this->close($fresh, TranslationRequest::COMPLETED, 'published', $origin, $memoryKey, $usage);

                return 'published';
            }

            if ($published->value === $value) {
                // Same words already live: just note they fit the new English.
                $published->forceFill([
                    'source_hash' => $source->source_hash,
                    'source_version' => $source->source_version,
                    'source_text' => $source->source_text,
                ])->save();
                $this->close($fresh, TranslationRequest::COMPLETED, 'unchanged', $origin, $memoryKey, $usage);

                return 'unchanged';
            }

            if ($origin === 'history') {
                // The English was changed back to wording that already had a live
                // translation in this language: bring that one back, the same way in
                // every language, instead of asking to review it again.
                TranslationSuggestion::query()
                    ->where('source_id', $source->id)
                    ->where('locale', $fresh->locale)
                    ->where('status', TranslationSuggestion::PENDING)
                    ->update(['status' => TranslationSuggestion::SUPERSEDED]);

                $published->revisions()->whereNull('archived_at')->update(['archived_at' => now()]);
                $next = $published->revision + 1;
                $published->forceFill([
                    'value' => $value,
                    'source_hash' => $source->source_hash,
                    'source_version' => $source->source_version,
                    'source_text' => $source->source_text,
                    'revision' => $next,
                    'origin' => 'history',
                    'published_at' => now(),
                ])->save();
                TranslationRevision::query()->create([
                    'translation_id' => $published->id,
                    'revision' => $next,
                    'value' => $value,
                    'source_hash' => $source->source_hash,
                    'source_version' => $source->source_version,
                    'source_text' => $source->source_text,
                    'origin' => 'history',
                ]);
                $this->close($fresh, TranslationRequest::COMPLETED, 'restored', $origin, $memoryKey, $usage);

                return 'restored';
            }

            // Something is live already: never replace it, ask an admin instead.
            TranslationSuggestion::query()
                ->where('source_id', $source->id)
                ->where('locale', $fresh->locale)
                ->where('status', TranslationSuggestion::PENDING)
                ->update(['status' => TranslationSuggestion::SUPERSEDED]);

            TranslationSuggestion::query()->create([
                'source_id' => $source->id,
                'locale' => $fresh->locale,
                'source_hash' => $source->source_hash,
                'source_version' => $source->source_version,
                'source_text' => $source->source_text,
                'base_revision' => $published->revision,
                'value' => $value,
                'origin' => $origin,
                'status' => TranslationSuggestion::PENDING,
                'generation_ref' => $fresh->generation_key,
            ]);
            $this->close($fresh, TranslationRequest::COMPLETED, 'suggested', $origin, $memoryKey, $usage);

            return 'suggested';
        });
    }

    private function close(TranslationRequest $request, string $status, ?string $result, ?string $origin, ?string $memoryKey, ?array $usage): void
    {
        $request->forceFill([
            'status' => $status,
            'result' => $result,
            'result_origin' => $origin,
            'memory_key' => $memoryKey,
            'usage' => $usage,
            'error' => null,
            'error_category' => null,
            'lease_token' => null,
            'lease_expires_at' => null,
            'completed_at' => now(),
        ])->save();
    }

    private function finish(TranslationRequest $request, string $token, string $status, ?string $result, ?string $origin, ?string $note = null): string
    {
        $updated = TranslationRequest::query()
            ->whereKey($request->id)
            ->where('lease_token', $token)
            ->update([
                'status' => $status,
                'result' => $result,
                'result_origin' => $origin,
                'error' => $note,
                'lease_token' => null,
                'lease_expires_at' => null,
                'completed_at' => now(),
                'updated_at' => now(),
            ]);

        return $updated ? ($result ?? $status) : 'lost-lease';
    }

    /**
     * Deferred work (translator switched off, paused, over budget, busy) waits
     * and is tried again later without counting as a try. Anything else has
     * already had its automatic retries inside ApiClient, so it is marked
     * failed: kept for checking, shown on the notice board, and retried by an
     * admin ("Try again") or translation:retry-failed (API standard items 7, 11, 28).
     */
    private function fail(TranslationRequest $request, string $token, TranslationProviderException $e): string
    {
        $update = [
            'error' => Str::limit($e->getMessage(), 1000),
            'error_category' => $e->category ?? ($e->temporary ? 'unexpected' : 'rejected'),
            'lease_token' => null,
            'lease_expires_at' => null,
            'updated_at' => now(),
        ];

        if ($e->deferred) {
            $update += [
                'status' => TranslationRequest::PENDING,
                'next_retry_at' => now()->addSeconds(max(30, $e->retryAfterSeconds ?? 300)),
                'attempts' => DB::raw('CASE WHEN attempts > 0 THEN attempts - 1 ELSE 0 END'),
            ];
        } else {
            $update += ['status' => TranslationRequest::FAILED, 'next_retry_at' => null];
        }

        TranslationRequest::query()->whereKey($request->id)->where('lease_token', $token)->update($update);

        // The scheduled safety net (DispatchPendingTranslations) picks deferred work up again when it is due.
        return $e->deferred ? 'deferred' : 'failed';
    }
}
