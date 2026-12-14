<?php

namespace Itqan\EventThemes;

use Itqan\EventThemes\Models\ThemeEvent;

/**
 * Builds the stylesheet of one event from its values and the project's areas:
 *
 * - CSS variables for every value that is set (--ev-header-background, ...),
 *   plus any existing site variable an area role names ('var' => '--sky');
 * - the project's rules (selector => property) for every colour that is set,
 *   with the same selector weight as the site's own CSS (wrapped in :where),
 *   so the site's hover and active states keep working;
 * - the decoration images ("art") behind their areas;
 * - the greeting bar's own styles.
 *
 * Nothing is written for a value that is not set: the normal design shows.
 */
class CssGenerator
{
    public function __construct(private readonly Areas $areas)
    {
    }

    public function generate(ThemeEvent $event): string
    {
        $values = ThemeValues::for($event);
        $scope = 'html[' . $this->attribute() . ']';
        $where = ':where(' . $scope . ')';
        $variables = [];
        $rules = [];

        foreach ($this->areas->all() as $key => $area) {
            foreach ($area['colors'] as $role => $color) {
                $value = $values->color($key, $role) ?? ($key === 'bar' ? $color['default'] : null);

                if ($value === null) {
                    continue;
                }

                $variables[Areas::variable($key, $role)] = $value;

                if ($color['var'] !== null) {
                    $variables[$color['var']] = $value;
                }

                foreach ($color['rules'] as $selector => $properties) {
                    foreach ($properties as $property => $template) {
                        $rules[] = $this->scoped($where, $selector) . ' { ' . $property . ': ' . str_replace('{value}', $value, $template) . '; }';
                    }
                }
            }

            foreach ($area['images'] as $slot => $image) {
                if ($url = $values->imageUrl($key, $slot)) {
                    $variables[Areas::variable($key, $slot)] = self::url($url);

                    if (! empty($image['cover'])) {
                        array_push($rules, ...$this->cover($where, (string) $image['cover'], self::url($url), $values->focus($key, $slot), $values->strength($key, $slot . '_strength') ?? 100));
                    }
                }

                if ($focus = $values->focus($key, $slot)) {
                    $variables[Areas::variable($key, $slot . '_focus')] = $focus;
                }
            }

            if ($area['strength'] !== null) {
                $strength = $values->strength($key) ?? $area['strength']['default'];
                $variables[Areas::variable($key, 'strength')] = (string) round($strength / 100, 2);
                $variables[Areas::variable($key, 'strength_pct')] = $strength . '%';
            }

            if ($area['art'] !== null && ($url = $values->imageUrl($key, 'art'))) {
                array_push($rules, ...$this->art($where, $area['art'], self::url($url), $values->side($key), $values->strength($key, 'art_strength') ?? 35));
            }
        }

        $css = '/* Event theme: ' . str_replace('*/', '', $event->name) . " */\n";

        if ($variables !== []) {
            // :root[...] weighs more than the site's own :root, so the site variables named in areas are replaced.
            $css .= ':root[' . $this->attribute() . "] {\n";

            foreach ($variables as $name => $value) {
                $css .= '  ' . $name . ': ' . $value . ";\n";
            }

            $css .= "}\n";
        }

        $css .= implode("\n", $rules) . ($rules ? "\n" : '');

        // The bar's and the preview note's own styles.
        $css .= $this->barCss();

        return $css;
    }

    public function attribute(): string
    {
        return preg_replace('/[^a-z0-9-]/', '', strtolower((string) config('event-themes.attribute', 'data-event-theme'))) ?: 'data-event-theme';
    }

    /** "a, b:hover" → ":where(html[...]) a, :where(html[...]) b:hover" */
    private function scoped(string $where, string $selector): string
    {
        return implode(', ', array_map(fn ($part) => $part === 'html' || $part === ':root' ? $where : $where . ' ' . $part, self::split($selector)));
    }

    /** @return list<string> the selectors of a list, split at the commas outside brackets ( :is(a, b) stays whole ) */
    public static function split(string $selector): array
    {
        $parts = [];
        $depth = 0;
        $current = '';

        foreach (str_split($selector) as $char) {
            $depth += match ($char) { '(', '[' => 1, ')', ']' => -1, default => 0 };

            if ($char === ',' && $depth === 0) {
                $parts[] = trim($current);
                $current = '';
            } else {
                $current .= $char;
            }
        }

        $parts[] = trim($current);

        return array_values(array_filter($parts, fn ($part) => $part !== ''));
    }

    /** @return list<string> */
    private function art(string $where, array $art, string $url, string $side, int $strength): array
    {
        $targets = array_map(fn ($part) => $where . ' ' . $part, self::split((string) $art['target']));
        $target = implode(', ', $targets);
        $pseudo = implode(', ', array_map(fn ($t) => $t . '::before', $targets));
        $opacity = round($strength / 100, 2);
        $size = (string) $art['size'];

        $placement = $art['mode'] === 'pattern'
            ? 'inset: 0; background: ' . $url . ' repeat; background-size: ' . $size . ';'
            : 'inset-block: 0; inset-inline-' . $side . ': 0; width: ' . $size . '; background: ' . $url . ' center / contain no-repeat;';

        return [
            $target . ' { position: relative; isolation: isolate; }',
            $pseudo . ' { content: ""; position: absolute; z-index: -1; ' . $placement . ' opacity: ' . $opacity . '; pointer-events: none; }',
        ];
    }

    /**
     * A picture that fills the whole background of a section (cropped to fit,
     * behind the content, which keeps its own backgrounds and colours).
     *
     * @return list<string>
     */
    private function cover(string $where, string $selector, string $url, ?string $focus, int $strength): array
    {
        $targets = array_map(fn ($part) => $where . ' ' . $part, self::split($selector));
        $pseudo = implode(', ', array_map(fn ($t) => $t . '::after', $targets));

        return [
            implode(', ', $targets) . ' { position: relative; isolation: isolate; }',
            $pseudo . ' { content: ""; position: absolute; inset: 0; z-index: -1; background: ' . $url . ' ' . ($focus ?? 'center') . ' / cover no-repeat; opacity: ' . round($strength / 100, 2) . '; pointer-events: none; }',
        ];
    }

    private function barCss(): string
    {
        $css = (string) file_get_contents(__DIR__ . '/../resources/css/bar.css');
        $height = max(24, min(80, (int) config('event-themes.bar.height', 38)));

        return str_replace('38px', $height . 'px', $css) . (string) file_get_contents(__DIR__ . '/../resources/css/banner.css');
    }

    /** url("...") with the characters that could end it escaped. */
    public static function url(string $url): string
    {
        return 'url("' . str_replace(['\\', '"', "\n", "\r"], ['\\\\', '\\"', '', ''], $url) . '")';
    }
}
