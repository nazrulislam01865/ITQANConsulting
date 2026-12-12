<?php

namespace Itqan\EventThemes;

use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemePreset;

/**
 * Readability check: the WCAG contrast ratio of the text and background
 * pairs listed in config('event-themes.contrast'), with the colours the
 * event would really show (its own, the preset's, else the normal design's).
 */
class Contrast
{
    public function __construct(private readonly Areas $areas)
    {
    }

    /** WCAG 2 contrast ratio of two #rrggbb colours (1 to 21). */
    public static function ratio(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return round((max($la, $lb) + 0.05) / (min($la, $lb) + 0.05), 2);
    }

    public static function luminance(string $hex): float
    {
        $hex = Areas::hex($hex) ?? '#000000';
        $channels = [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];

        $linear = array_map(static function (int $c): float {
            $c /= 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $channels);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }

    /**
     * Pairs below the minimum. Only pairs where the event changes at least one
     * of the two colours are checked: the normal design is not the event's problem.
     *
     * @return list<array{label:string,text:string,background:string,ratio:float}>
     */
    public function problems(ThemeEvent|ThemePreset $source): array
    {
        $values = ThemeValues::for($source);
        $minimum = (float) config('event-themes.contrast_minimum', 4.5);
        $problems = [];

        foreach ($this->pairs() as [$textPath, $backgroundPath, $label]) {
            [$ta, $tr] = explode('.', $textPath, 2);
            [$ba, $br] = explode('.', $backgroundPath, 2);
            $textOwn = $values->color($ta, $tr);
            $backgroundOwn = $values->color($ba, $br);

            if ($textOwn === null && $backgroundOwn === null) {
                continue;
            }

            $text = $textOwn ?? $this->areas->defaultColor($textPath);
            $background = $backgroundOwn ?? $this->areas->defaultColor($backgroundPath);

            if ($text === null || $background === null) {
                continue;
            }

            $ratio = self::ratio($text, $background);

            if ($ratio < $minimum) {
                $problems[] = ['label' => $label, 'text' => $text, 'background' => $background, 'ratio' => $ratio];
            }
        }

        return $problems;
    }

    /** @return list<array{0:string,1:string,2:string}> the configured pairs plus the greeting bar's */
    public function pairs(): array
    {
        $pairs = [];

        if ($this->areas->find('bar')) {
            $pairs[] = ['bar.text', 'bar.background', 'Greeting bar text'];
        }

        foreach ((array) config('event-themes.contrast', []) as $pair) {
            if (is_array($pair) && count($pair) >= 2 && str_contains((string) $pair[0], '.') && str_contains((string) $pair[1], '.')) {
                $pairs[] = [(string) $pair[0], (string) $pair[1], (string) ($pair[2] ?? $pair[0] . ' on ' . $pair[1])];
            }
        }

        return $pairs;
    }
}
