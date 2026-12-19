<?php

namespace Itqan\TranslationEngine\ScreenText;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\Sources\PageTextProvider;
use Itqan\TranslationEngine\Sources\ScreenTextProvider;
use Itqan\TranslationEngine\Support\LocalDigits;
use Itqan\TranslationEngine\TranslatableField;
use Itqan\TranslationEngine\TranslationManager;
use Throwable;

/**
 * Screen text: every fixed piece of text on the project's screens, found by
 * "php artisan translation:scan" (and, if allowed, while pages are shown),
 * saved as translation sources of type "screen_text" and translated like any
 * other field. The dictionary is source template => published translation,
 * per language, for the page filter and the browser script.
 */
class Dictionary
{
    /** @var array<string,array<string,string>> */
    private array $loaded = [];

    /** @var array<string,true>|null */
    private ?array $known = null;

    /** @var array<string,string> key => template, found in this request and not saved yet */
    private array $found = [];

    /** The browser script (resources/js/screen-text.js). */
    public static function script(): string
    {
        static $js = null;

        return $js ??= (string) @file_get_contents(__DIR__ . '/../../resources/js/screen-text.js');
    }

    public static function enabled(): bool
    {
        return (bool) config('translation.auto.enabled', false);
    }

    /** @return array<string,string> template => translated template, for one language */
    public function for(string $locale): array
    {
        if ($locale === Languages::source() || ! TranslationManager::ready()) {
            return [];
        }

        if (isset($this->loaded[$locale])) {
            return $this->loaded[$locale];
        }

        try {
            $version = $this->version($locale);

            return $this->loaded[$locale] = Cache::remember('translation-engine.screen-text.' . $locale . '.' . $version, now()->addDay(), fn () => $this->build($locale));
        } catch (Throwable $e) {
            report($e);

            return $this->loaded[$locale] = [];
        }
    }

    /** Changes whenever a translation in this language is published, changed or removed. */
    public function version(string $locale): string
    {
        $row = Translation::query()->where('locale', $locale)->selectRaw('count(*) as c, max(updated_at) as u')->first();

        return substr(sha1($row?->c . '|' . $row?->u . '|' . TranslationSource::query()->where('active', true)->max('updated_at')), 0, 12);
    }

    /** One piece of text in the language, or null when there is no translation. */
    public function translate(string $text, string $locale): ?string
    {
        $segment = Segment::from($text);

        if ($segment === null) {
            return null;
        }

        $translated = $this->for($locale)[$segment->template] ?? null;

        if ($translated === null) {
            return null;
        }

        return $segment->restore($translated, LocalDigits::uses($locale) ? fn (string $n) => LocalDigits::apply($n, $locale) : null);
    }

    /** Notes text seen on a source-language page; saved after the response (see flushFound). */
    public function noteSeen(string $text): void
    {
        $segment = Segment::from($text);

        if ($segment === null || count($this->found) >= (int) config('translation.auto.discover_limit', 100)) {
            return;
        }

        $key = Segment::key($segment->template);

        if (! isset($this->known()[$key])) {
            $this->found[$key] = $segment->template;
        }
    }

    public function flushFound(): int
    {
        $found = $this->found;
        $this->found = [];

        return $found === [] ? 0 : $this->register(array_values($found));
    }

    /**
     * Saves texts as screen text and queues their translation. Text that is
     * already known (as screen text or as @ui page text) is left alone.
     *
     * @param  iterable<string>  $texts  source-language text, raw or normalised
     * @return int how many were new
     */
    public function register(iterable $texts, bool $queue = true): int
    {
        if (! TranslationManager::ready()) {
            return 0;
        }

        $known = $this->known();
        $manager = app(TranslationManager::class);
        $new = 0;

        foreach ($texts as $text) {
            $segment = Segment::from($text);

            if ($segment === null || isset($known[$key = Segment::key($segment->template)])) {
                continue;
            }

            $manager->syncField(self::field($segment->template), $queue);
            $known[$key] = true;
            $new++;
        }

        if ($new > 0) {
            $this->forgetKnown();
        }

        return $new;
    }

    public static function field(string $template, bool $active = true): TranslatableField
    {
        return TranslatableField::make(
            ScreenTextProvider::TYPE,
            Segment::key($template),
            'text',
            $template,
            'text',
            'interface_text',
            $active,
            ScreenTextProvider::GROUP,
            Str::limit($template, 120, '…'),
        );
    }

    /** @return array<string,true> keys of every text already known (screen text and @ui page text) */
    public function known(): array
    {
        if ($this->known !== null) {
            return $this->known;
        }

        try {
            return $this->known = Cache::remember('translation-engine.screen-text.known', now()->addHour(), function (): array {
                $keys = [];

                TranslationSource::query()
                    ->whereIn('source_type', [ScreenTextProvider::TYPE, PageTextProvider::TYPE])
                    ->get(['source_text'])
                    ->each(function ($row) use (&$keys): void {
                        if ($segment = Segment::from((string) $row->source_text)) {
                            $keys[Segment::key($segment->template)] = true;
                        }
                    });

                return $keys;
            });
        } catch (Throwable) {
            return $this->known = [];
        }
    }

    public function forgetKnown(): void
    {
        $this->known = null;
        Cache::forget('translation-engine.screen-text.known');
    }

    /** @return array<string,string> */
    private function build(string $locale): array
    {
        if (! Schema::hasTable('translations')) {
            return [];
        }

        $map = [];

        Translation::query()
            ->join('translation_sources', 'translation_sources.id', '=', 'translations.source_id')
            ->where('translations.locale', $locale)
            ->where('translation_sources.active', true)
            ->whereIn('translation_sources.source_type', [ScreenTextProvider::TYPE, PageTextProvider::TYPE])
            ->orderBy('translation_sources.source_type') // page text first, so screen text wins on the same words
            ->get(['translation_sources.source_type', 'translation_sources.source_text', 'translations.value'])
            ->each(function ($row) use (&$map): void {
                $value = trim((string) $row->value);
                $segment = Segment::from((string) $row->source_text);

                // Page text written with digits has no placeholders in its translation: only use it when it has no numbers.
                if ($value === '' || $segment === null || ($row->source_type === PageTextProvider::TYPE && $segment->numbers !== [])) {
                    return;
                }

                $map[$segment->template] = $value;
            });

        return $map;
    }
}
