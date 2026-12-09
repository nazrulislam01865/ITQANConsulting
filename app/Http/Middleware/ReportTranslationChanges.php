<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Admin\TranslationController;
use App\Models\Language;
use App\Models\Translation;
use App\Models\TranslationRequest;
use App\Models\TranslationSource;
use App\Models\TranslationSuggestion;
use App\Services\Translation\TranslationChangeLog;
use App\Services\Translation\TranslationManager;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After an admin saves English anywhere (a home section, a menu, an insight…),
 * the message on the next page also says what happened to each language:
 * up to date, waiting for review (with a link), still being made, or failed.
 */
class ReportTranslationChanges
{
    public function handle(Request $request, Closure $next): Response
    {
        app(TranslationChangeLog::class)->clear();
        $response = $next($request);

        if (! $response instanceof RedirectResponse || $request->routeIs('admin.translations.*') || ! TranslationManager::ready()) {
            return $response;
        }

        $ids = app(TranslationChangeLog::class)->ids();
        if ($ids === []) {
            return $response;
        }

        try {
            $request->session()->flash('translation_notice', $this->summary($ids));
        } catch (\Throwable $e) {
            report($e); // A missing note must never stop the save itself.
        }

        return $response;
    }

    /**
     * @param list<int> $ids
     * @return array{text:string,lines:list<array{language:string,state:string,text:string}>,link:?string}
     */
    private function summary(array $ids): array
    {
        $manager = app(TranslationManager::class);
        $sources = TranslationSource::query()->whereIn('id', $ids)->get()->keyBy('id');
        $fields = $sources->count();
        $lines = [];
        $link = null;

        foreach (Language::query()->targets()->ordered()->get() as $language) {
            $pending = TranslationSuggestion::query()->pending()->whereIn('source_id', $ids)->where('locale', $language->code)->count();
            $failed = TranslationRequest::query()->whereIn('source_id', $ids)->where('locale', $language->code)
                ->where('status', TranslationRequest::FAILED)
                ->whereRaw('source_version = (select source_version from translation_sources where translation_sources.id = translation_requests.source_id)')
                ->count();
            $open = TranslationRequest::query()->whereIn('source_id', $ids)->where('locale', $language->code)
                ->whereIn('status', TranslationRequest::OPEN)->count();
            $current = Translation::query()->whereIn('source_id', $ids)->where('locale', $language->code)->get()
                ->filter(fn (Translation $t) => ($s = $sources->get($t->source_id)) && $t->isCurrentFor($s))->count();

            [$state, $text] = match (true) {
                $failed > 0 => ['failed', $failed . ' could not be translated. Open Translator to see why.'],
                $pending > 0 => ['pending', $pending . ' new ' . ($pending === 1 ? 'translation is' : 'translations are') . ' waiting for your review. The current one stays on the website until you choose.'],
                $open > 0 => ['queued', 'Being translated now. It appears in Review when ready.'],
                $current === $fields => ['current', 'Up to date.'],
                ! $language->auto_translate => ['off', 'Not updated: making new translations is switched off for this language.'],
                ! $manager->enabled() => ['off', 'Not updated: making translations is switched off.'],
                default => ['outdated', 'Still shows the translation of the old English.'],
            };

            if ($state === 'pending' && $link === null) {
                $group = $sources->firstWhere(fn ($s) => TranslationSuggestion::query()->pending()->where('source_id', $s->id)->where('locale', $language->code)->exists())?->group_key;
                $link = route('admin.translations.review', array_filter([
                    'locale' => $language->code,
                    'group' => $group && TranslationController::editPageFor($group) ? $group : null,
                ]));
            }

            $lines[] = ['language' => $language->name, 'state' => $state, 'text' => $text];
        }

        return [
            'text' => 'English changed in ' . $fields . ' ' . ($fields === 1 ? 'field' : 'fields') . '. Translations:',
            'lines' => $lines,
            'link' => $link,
        ];
    }
}
