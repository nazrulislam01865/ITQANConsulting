<?php

namespace Itqan\TranslationEngine\Sources;

use Illuminate\Database\Eloquent\Model;
use Itqan\TranslationEngine\Contracts\SourceProvider;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\ScreenText\Dictionary;
use Itqan\TranslationEngine\TranslationManager;

/**
 * Screen text found automatically (translation:scan, or while pages are shown).
 * The list lives in the translation sources themselves: there is no config to
 * keep up to date. An entry switched off in the admin stays off.
 */
class ScreenTextProvider implements SourceProvider
{
    public const TYPE = 'screen_text';
    public const GROUP = 'screen_text';

    public function types(): array
    {
        return [];
    }

    public function all(): iterable
    {
        if (! Dictionary::enabled() || ! TranslationManager::ready()) {
            return [];
        }

        return TranslationSource::query()
            ->where('source_type', self::TYPE)
            ->orderBy('id')
            ->get(['source_text', 'active'])
            ->map(fn (TranslationSource $source) => Dictionary::field((string) $source->source_text, (bool) $source->active))
            ->all();
    }

    public function fieldsFor(Model $model): array
    {
        return [];
    }

    public function dependents(Model $model): iterable
    {
        return [];
    }

    public function groups(): array
    {
        return [self::GROUP => ['label' => 'Screen text (found automatically)', 'url' => null]];
    }
}
