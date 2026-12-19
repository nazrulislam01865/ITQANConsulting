<?php

namespace Itqan\TranslationEngine\Support;

use Illuminate\Support\Str;
use Itqan\TranslationEngine\Sources\PageTextProvider;
use Itqan\TranslationEngine\TranslationResolver;

/**
 * Page wording written in the source language right in the template:
 *
 *   {{ Ui::t('leave', 'Apply for leave') }}   or   @uit('leave', 'Apply for leave')
 *
 * The key is built from the text ("leave.apply_for_leave"). When that key is in
 * the page-text config (ui_text.php), its translation in the current language is
 * shown; when it is missing, the text is shown as written, so a page never breaks.
 */
class Ui
{
    public static function key(string $group, string $text): string
    {
        $name = Str::limit(Str::snake(Str::ascii(preg_replace('/[^\pL\pN]+/u', ' ', $text) ?? $text)), 60, '');
        $name = trim(preg_replace('/_+/', '_', $name) ?? '', '_');

        return $group . '.' . ($name !== '' ? $name : substr(sha1($text), 0, 12));
    }

    public static function t(string $group, string $text, ?string $locale = null): string
    {
        $key = self::key($group, $text);

        if (PageTextProvider::english($key) === null) {
            return $text;
        }

        return app(TranslationResolver::class)->pageText($key, $locale);
    }
}
