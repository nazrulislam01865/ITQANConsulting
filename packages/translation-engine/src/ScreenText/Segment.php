<?php

namespace Itqan\TranslationEngine\ScreenText;

/**
 * One piece of screen text made comparable: entities decoded, spaces collapsed,
 * and numbers taken out as placeholders ({n_a}, {n_b}...), so "Showing 1 to 25
 * of 340" and "Showing 26 to 50 of 340" are the same text to translate once.
 * The browser script does exactly the same (resources/js/screen-text.js).
 */
final class Segment
{
    private const NUMBER = '/\d[\d.,:\/\-]*\d|\d/';

    /** @param list<string> $numbers */
    private function __construct(public readonly string $template, public readonly array $numbers)
    {
    }

    public static function normalize(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $text)));
    }

    /** Null when the text is not worth translating (no letters, too long, an address). */
    public static function from(string $text): ?self
    {
        $text = self::normalize($text);

        if ($text === '' || ! preg_match('/\p{L}/u', $text) || mb_strlen($text) > (int) config('translation.auto.max_length', 500)) {
            return null;
        }

        if (filter_var($text, FILTER_VALIDATE_EMAIL) || preg_match('~^(https?://|www\.|/)\S*$~i', $text)) {
            return null;
        }

        $numbers = [];
        $template = preg_replace_callback(self::NUMBER, function (array $m) use (&$numbers): string {
            $numbers[] = $m[0];

            return '{' . self::name(count($numbers) - 1) . '}';
        }, $text);

        // Too many numbers to keep apart: leave the text as it is.
        if (count($numbers) > 26) {
            return new self($text, []);
        }

        return new self((string) $template, $numbers);
    }

    /** The translated template with this text's own numbers put back. */
    public function restore(string $translated, ?callable $digits = null): string
    {
        foreach ($this->numbers as $i => $number) {
            $translated = str_replace('{' . self::name($i) . '}', $digits ? $digits($number) : $number, $translated);
        }

        return $translated;
    }

    public static function key(string $template): string
    {
        return sha1($template);
    }

    private static function name(int $i): string
    {
        return 'n_' . chr(97 + $i);
    }
}
