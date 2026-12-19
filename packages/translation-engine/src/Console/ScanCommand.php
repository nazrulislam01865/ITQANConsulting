<?php

namespace Itqan\TranslationEngine\Console;

use Illuminate\Console\Command;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\ScreenText\Dictionary;
use Itqan\TranslationEngine\ScreenText\HtmlTranslator;
use Itqan\TranslationEngine\ScreenText\Segment;
use Itqan\TranslationEngine\Sources\ScreenTextProvider;
use Itqan\TranslationEngine\TranslationManager;
use Symfony\Component\Finder\Finder;

/**
 * Finds the fixed text of every screen, so nothing has to be wrapped by hand:
 * - Blade templates: the text between tags and the readable attributes
 *   (placeholder, title, alt, aria-label, button values). Text joined to a
 *   {{ value }} is left out: it is not the same on every page.
 * - PHP and Blade: strings given to __(), trans(), @lang(), and flash messages
 *   (->with('status', '...'), ->with('success', '...') and the like).
 * Every new text becomes screen text and is queued for translation. Run it
 * after each deploy (or let the schedule do it: config translation.auto.scan_on_schedule).
 */
class ScanCommand extends Command
{
    protected $signature = 'translation:scan
        {--path=* : Folders to scan (default: config translation.auto.paths)}
        {--dry-run : Only list what would be added}
        {--prune : Switch off screen text that is no longer found}';

    protected $description = 'Find the fixed text of every screen and queue it for translation';

    public function handle(Dictionary $dictionary): int
    {
        if (! Dictionary::enabled()) {
            $this->components->warn('Whole-page translation is off (translation.auto.enabled). Scanning anyway.');
        }

        if (! TranslationManager::ready()) {
            $this->components->error('Run the migrations first (php artisan migrate).');

            return self::FAILURE;
        }

        $paths = array_filter((array) ($this->option('path') ?: config('translation.auto.paths', [resource_path('views'), app_path()])), 'is_dir');
        $texts = [];

        foreach ((new Finder())->files()->in($paths)->name(['*.blade.php', '*.php'])->exclude(['vendor', 'node_modules']) as $file) {
            $content = $file->getContents();

            foreach (self::fromPhp($content) as $text) {
                $texts[] = $text;
            }

            if (str_ends_with($file->getFilename(), '.blade.php')) {
                foreach (self::fromBlade($content) as $text) {
                    $texts[] = $text;
                }
            }
        }

        $templates = [];

        foreach ($texts as $text) {
            if ($segment = Segment::from($text)) {
                $templates[Segment::key($segment->template)] = $segment->template;
            }
        }

        $known = $dictionary->known();
        $new = array_diff_key($templates, $known);
        $this->components->info(count($templates) . ' texts found in ' . count($paths) . ' folder(s), ' . count($new) . ' new.');

        if ($this->option('dry-run')) {
            foreach (array_slice($new, 0, 200) as $template) {
                $this->line('  + ' . $template);
            }

            return self::SUCCESS;
        }

        $added = $dictionary->register(array_values($new));
        $this->components->twoColumnDetail('Added and queued for translation', (string) $added);

        if ($this->option('prune')) {
            $gone = TranslationSource::query()->where('source_type', ScreenTextProvider::TYPE)->where('active', true)
                ->whereNotIn('source_key', array_keys($templates) ?: [''])->get();
            $manager = app(TranslationManager::class);
            $gone->each(fn (TranslationSource $s) => $manager->syncField(Dictionary::field((string) $s->source_text, false), false));
            $this->components->twoColumnDetail('Switched off (no longer found)', (string) $gone->count());
        }

        return self::SUCCESS;
    }

    /** @return list<string> */
    public static function fromBlade(string $blade): array
    {
        // Comments, PHP blocks and the content of @verbatim are never screen text.
        $blade = (string) preg_replace(['/\{\{--.*?--\}\}/s', '/@php\b(?!\s*\().*?@endphp/s', '/<\?php.*?\?>/s', '/@verbatim.*?@endverbatim/s'], '', $blade);
        // Echoes become a marker; directives (which print nothing) become a split point.
        $blade = (string) preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', "\x01", $blade);
        $blade = (string) preg_replace('/(?<![\w@])@[a-zA-Z]+(\s*\((?:[^()\'"]|\'(?:\\\\.|[^\'])*\'|"(?:\\\\.|[^"])*"|\((?:[^()]|\([^()]*\))*\))*\))?/', "\x02", $blade);

        $texts = [];

        HtmlTranslator::translate($blade, function (string $text) use (&$texts): ?string {
            foreach (explode("\x02", $text) as $piece) {
                // A piece joined to a printed value changes from page to page: leave it.
                if (! str_contains($piece, "\x01")) {
                    $texts[] = $piece;
                }
            }

            return null;
        });

        return array_values(array_filter($texts, fn (string $t) => ! str_contains($t, "\x01") && ! preg_match('/[<>{}$]|->|=>/', $t)));
    }

    /** @return list<string> */
    public static function fromPhp(string $php): array
    {
        $string = '(?:\'((?:\\\\.|[^\'\\\\])*)\'|"((?:\\\\.|[^"\\\\$])*)")';
        $patterns = [
            '/(?<![\w>])(?:__|trans|trans_choice|@lang)\(\s*' . $string . '/',
            '/->with\(\s*[\'"](?:status|success|error|message|warning|info|notice)[\'"]\s*,\s*' . $string . '/',
            '/->withErrors\(\s*\[\s*[\'"][\w.]+[\'"]\s*=>\s*' . $string . '/',
        ];

        $texts = [];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $php, $m, PREG_SET_ORDER);

            foreach ($m as $match) {
                $text = stripcslashes($match[1] !== '' ? $match[1] : ($match[2] ?? ''));

                // Translation keys ("auth.failed") are not text.
                if ($text !== '' && ! preg_match('/^[\w-]+(\.[\w-]+)+$/', $text) && ! preg_match('/(?<![\w:]):[a-z_]+\b/i', $text)) {
                    $texts[] = $text;
                }
            }
        }

        return $texts;
    }
}
