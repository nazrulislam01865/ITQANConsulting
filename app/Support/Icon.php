<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Draws the site's line icons (config/icons.php, from Lucide) with one stroke
 * width, so every icon on the site looks like part of one set.
 *
 * Icon boxes in the admin take an icon name. Older content may still hold a
 * text symbol (such as ↗); the common ones are drawn with the matching icon,
 * and anything else is shown as typed.
 */
class Icon
{
    public const STROKE = 1.75;

    /** Text symbols used before the icon set, and the icon that replaces each. */
    private const SYMBOLS = [
        '↗' => 'arrow-up-right',
        '→' => 'arrow-right',
        '←' => 'arrow-left',
        '↑' => 'arrow-up',
        '↓' => 'arrow-down',
        '↘' => 'arrow-down-right',
        '⇄' => 'arrow-left-right',
        '✓' => 'check',
        '✔' => 'check',
        '+' => 'plus',
        '⊕' => 'circle-plus',
        '◎' => 'target',
        '◇' => 'diamond',
        '✦' => 'sparkle',
        '✧' => 'sparkles',
        '☰' => 'menu',
        '</>' => 'code-xml',
        '▯' => 'smartphone',
    ];

    /** Arrows that may end a button's text, such as "Send enquiry ↗". */
    private const TRAILING_ARROWS = ['↗', '→', '↓', '↘'];

    public static function exists(?string $name): bool
    {
        return is_string($name) && $name !== '' && is_string(config('icons.' . $name));
    }

    /** One icon as inline SVG; empty when the name is unknown. */
    public static function svg(string $name, int $size = 18, string $class = ''): HtmlString
    {
        $paths = config('icons.' . $name);

        if (! is_string($paths)) {
            return new HtmlString('');
        }

        $classes = trim('icon icon-' . $name . ' ' . $class);

        return new HtmlString(sprintf(
            '<svg class="%s" viewBox="0 0 24 24" width="%d" height="%d" fill="none" stroke="currentColor" stroke-width="%s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%s</svg>',
            e($classes),
            $size,
            $size,
            self::STROKE,
            $paths
        ));
    }

    /** The icon name an admin Icon box value stands for, or null. */
    public static function nameFor(?string $value): ?string
    {
        $value = trim((string) $value);

        if (self::exists(strtolower($value))) {
            return strtolower($value);
        }

        return self::SYMBOLS[$value] ?? null;
    }

    /** An admin Icon box value: the icon when it names one, else the text as typed. */
    public static function badge(?string $value, int $size = 18, string $class = ''): HtmlString
    {
        $name = self::nameFor($value);

        return $name ? self::svg($name, $size, $class) : new HtmlString(e((string) $value));
    }

    /**
     * Button or link text: an arrow symbol at the end ("Send enquiry ↗") is
     * drawn as the matching icon. The rest of the text is escaped.
     */
    public static function text(?string $text, int $size = 16): HtmlString
    {
        $text = trim((string) $text);

        foreach (self::TRAILING_ARROWS as $arrow) {
            if ($text !== $arrow && str_ends_with($text, $arrow)) {
                $label = rtrim(substr($text, 0, -strlen($arrow)));

                return new HtmlString(e($label) . ' ' . self::svg(self::SYMBOLS[$arrow], $size));
            }
        }

        return new HtmlString(e($text));
    }

    /** Icon names for the admin's Icon box suggestions. */
    public static function names(): array
    {
        return array_keys((array) config('icons', []));
    }
}
