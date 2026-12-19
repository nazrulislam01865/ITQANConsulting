<?php

namespace Itqan\TranslationEngine\ScreenText;

/**
 * Walks an HTML string (a whole page or a Livewire fragment) and hands every
 * piece of visible text, and the readable attributes (placeholder, title, alt,
 * aria-label, button values), to a callback that may replace it.
 *
 * It works on the text itself, not a DOM: markup it does not touch stays
 * byte for byte as it was, so Alpine (@click, x-on:), Livewire (wire:) and
 * Blade components are never broken. Skipped: script, style, textarea, pre,
 * code, svg, and any element marked translate="no", class "notranslate" or
 * data-no-translate (with everything inside it).
 */
final class HtmlTranslator
{
    private const RAW = ['script', 'style', 'textarea', 'pre', 'code', 'svg', 'math', 'noscript', 'iframe'];
    private const VOID = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
    private const ATTRIBUTES = ['placeholder', 'title', 'alt', 'aria-label', 'aria-description', 'data-confirm', 'label'];
    private const TOKEN = '/<!--.*?-->|<!\[CDATA\[.*?\]\]>|<![^>]*>|<\/?[a-zA-Z][\w:.\-]*(?:[^>"\']|"[^"]*"|\'[^\']*\')*>/s';

    /** @param callable(string $text, string $where): ?string $translate gets the raw text (entities as in the page), returns the new escaped text or null */
    public static function translate(string $html, callable $translate): string
    {
        $out = '';
        $offset = 0;
        $skip = null; // [tag, depth] of the element whose content is left alone

        preg_match_all(self::TOKEN, $html, $tokens, PREG_OFFSET_CAPTURE);

        foreach ($tokens[0] as [$tag, $position]) {
            if ($position > $offset) {
                $text = substr($html, $offset, $position - $offset);
                $out .= $skip === null ? self::text($text, $translate) : $text;
            }

            $offset = $position + strlen($tag);

            if (! preg_match('/^<(\/?)([a-zA-Z][\w:.\-]*)/', $tag, $m)) {
                $out .= $tag; // comment, doctype

                continue;
            }

            $closing = $m[1] === '/';
            $name = strtolower($m[2]);

            if ($skip !== null) {
                if ($name === $skip[0] && ! str_ends_with($tag, '/>')) {
                    $skip[1] += $closing ? -1 : 1;
                    if ($skip[1] === 0) {
                        $skip = null;
                    }
                }
                $out .= $tag;

                continue;
            }

            if ($closing) {
                $out .= $tag;

                continue;
            }

            $excluded = self::excluded($tag);

            if (! $excluded) {
                $tag = self::attributes($tag, $name, $translate);
            }

            $out .= $tag;

            if (($excluded || in_array($name, self::RAW, true)) && ! in_array($name, self::VOID, true) && ! str_ends_with($tag, '/>')) {
                $skip = [$name, 1];
            }
        }

        if ($offset < strlen($html)) {
            $rest = substr($html, $offset);
            $out .= $skip === null ? self::text($rest, $translate) : $rest;
        }

        return $out;
    }

    private static function text(string $text, callable $translate): string
    {
        if (trim($text) === '' || ! preg_match('/\p{L}/u', $text)) {
            return $text;
        }

        // Blade or JS template syntax left in the page is not screen text.
        if (str_contains($text, '{{') || str_contains($text, '{!!')) {
            return $text;
        }

        $new = $translate($text, 'text');

        if ($new === null) {
            return $text;
        }

        preg_match('/^\s*/u', $text, $lead);
        preg_match('/\s*$/u', $text, $trail);

        return $lead[0] . $new . $trail[0];
    }

    private static function excluded(string $tag): bool
    {
        return (bool) preg_match('/\stranslate\s*=\s*["\']?no\b|\sdata-no-translate\b|\sclass\s*=\s*(["\'])(?:(?!\1).)*\bnotranslate\b/i', $tag);
    }

    private static function attributes(string $tag, string $name, callable $translate): string
    {
        $names = self::ATTRIBUTES;

        if ($name === 'input' && preg_match('/\stype\s*=\s*["\']?(submit|button|reset)\b/i', $tag)) {
            $names[] = 'value';
        }

        $pattern = '/(\s)(' . implode('|', array_map('preg_quote', $names)) . ')(\s*=\s*)("([^"]*)"|\'([^\']*)\')/i';

        return (string) preg_replace_callback($pattern, function (array $m) use ($translate): string {
            $quote = $m[4][0];
            $value = $quote === '"' ? $m[5] : ($m[6] ?? '');

            if (! preg_match('/\p{L}/u', $value) || str_contains($value, '{{')) {
                return $m[0];
            }

            $new = $translate($value, 'attribute');

            return $new === null ? $m[0] : $m[1] . $m[2] . $m[3] . $quote . $new . $quote;
        }, $tag);
    }
}
