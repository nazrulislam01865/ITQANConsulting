<?php

namespace Itqan\EventThemes;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Itqan\EventThemes\Casts\UtcDateTime;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemeSetting;
use Throwable;

/**
 * Which event, if any, the current page shows.
 *
 * The server compares the time with the enabled events on each request (no
 * scheduled job that could be missed). The answer is remembered for up to
 * config('event-themes.cache_seconds'), and never past the next start or end
 * time, so a theme switches on the minute. Saving an event forgets it.
 *
 * An admin's preview (a session value set from the admin) wins over the
 * schedule, for that admin's browser only.
 */
class ThemeResolver
{
    public const CACHE_KEY = 'event-themes:live';
    public const PREVIEW_KEY = 'event_themes_preview';

    private bool $resolved = false;
    private ?ThemeEvent $event = null;
    private bool $preview = false;

    /** @var array<string,mixed> values worked out once per request */
    private array $memo = [];

    public function remember(string $key, \Closure $make): mixed
    {
        return array_key_exists($key, $this->memo) ? $this->memo[$key] : ($this->memo[$key] = $make());
    }

    /** The event the current page shows, or null for the normal design. */
    public function current(): ?ThemeEvent
    {
        if (! $this->resolved) {
            $this->resolved = true;
            $this->event = $this->previewEvent() ?? $this->live();
        }

        return $this->event;
    }

    public function isPreview(): bool
    {
        $this->current();

        return $this->preview;
    }

    /** The scheduled event live right now (ignores previews). */
    public function live(?CarbonImmutable $now = null): ?ThemeEvent
    {
        if (! config('event-themes.enabled', true)) {
            return null;
        }

        try {
            $now ??= CarbonImmutable::now('UTC');
            $cached = $this->cache()->get(self::CACHE_KEY);

            if (! is_array($cached) || ($cached['until'] ?? 0) <= $now->getTimestamp()) {
                $cached = $this->lookup($now);
                $ttl = max(1, min((int) config('event-themes.cache_seconds', 60), $cached['until'] - $now->getTimestamp()));
                $this->cache()->put(self::CACHE_KEY, $cached, $ttl);
            }

            return $cached['id'] ? ThemeEvent::query()->with('preset')->find($cached['id']) : null;
        } catch (Throwable $e) {
            // Missing tables (before migrating) or a database hiccup: the normal design, never an error page.
            report($e);

            return null;
        }
    }

    /** Forget the remembered answer: called after every change in the admin. */
    public function forget(): void
    {
        $this->cache()->forget(self::CACHE_KEY);
        $this->resolved = false;
        $this->event = null;
        $this->preview = false;
        $this->memo = [];
    }

    public function startPreview(ThemeEvent $event): void
    {
        session()->put(self::PREVIEW_KEY, [
            'id' => $event->id,
            'until' => CarbonImmutable::now()->addMinutes(max(1, (int) config('event-themes.preview.minutes', 120)))->getTimestamp(),
        ]);
        $this->resolved = false;
    }

    public function stopPreview(): void
    {
        session()->forget(self::PREVIEW_KEY);
        $this->resolved = false;
    }

    /**
     * @return array{id:?int,until:int} the live event's id and the time this answer
     *         stops being true (the next start or end of an enabled event)
     */
    private function lookup(CarbonImmutable $now): array
    {
        $horizon = $now->getTimestamp() + 86400;

        if (ThemeSetting::paused()) {
            return ['id' => null, 'until' => $horizon];
        }

        $at = $now->format(UtcDateTime::FORMAT);
        // The event that started last wins if two overlap (the admin refuses overlaps, this is the safety net).
        $live = ThemeEvent::query()->liveAt($now)->orderByDesc('starts_at')->orderByDesc('id')->first(['id', 'starts_at', 'ends_at']);

        $nextStart = ThemeEvent::query()->where('is_enabled', true)->where('starts_at', '>', $at)->min('starts_at');
        $nextEnd = ThemeEvent::query()->where('is_enabled', true)->where('ends_at', '>', $at)->min('ends_at');

        $until = $horizon;

        foreach ([$nextStart, $nextEnd] as $moment) {
            if ($moment !== null) {
                $until = min($until, CarbonImmutable::parse($moment, 'UTC')->getTimestamp());
            }
        }

        return ['id' => $live?->id, 'until' => $until];
    }

    private function previewEvent(): ?ThemeEvent
    {
        $request = request();

        if (! $request->hasSession()) {
            return null;
        }

        $preview = $request->session()->get(self::PREVIEW_KEY);

        if (! is_array($preview) || ($preview['until'] ?? 0) < time()) {
            return null;
        }

        try {
            $event = ThemeEvent::query()->with('preset')->find($preview['id'] ?? 0);
        } catch (Throwable) {
            return null;
        }

        $this->preview = $event !== null;

        return $event;
    }

    private function cache(): Repository
    {
        return Cache::store(config('event-themes.cache_store'));
    }

    /** True once the module's tables exist (before "migrate" the site simply shows its normal design). */
    public static function installed(): bool
    {
        try {
            return Schema::hasTable('event_themes');
        } catch (Throwable) {
            return false;
        }
    }
}
