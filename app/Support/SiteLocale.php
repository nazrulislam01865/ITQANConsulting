<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Support\LocalDigits;

/**
 * The language a public page is shown in, and its web address.
 *
 * English lives at "/", every other language at its own slug ("/bn", "/zh-cn",
 * "/fr"), as set in Admin > Translations > Languages. A language that is not yet
 * "shown on the website" can only be opened by a signed-in admin, as a preview.
 * The languages themselves come from the translation engine, never from a list here.
 */
final class SiteLocale
{
    public static function source(): string
    {
        return Languages::source();
    }

    /** Code of the language this request is shown in (en, bn, zh-CN...). */
    public static function current(): string
    {
        return self::engine()->current();
    }

    public static function isTranslated(): bool
    {
        return self::current() !== self::source();
    }

    public static function slug(string $code): ?string
    {
        return self::engine()->slug($code);
    }

    /** Is this address part a language of the site? */
    public static function isSlug(string $slug): bool
    {
        return self::engine()->findBySlug($slug) !== null;
    }

    public static function htmlLang(?string $code = null): string
    {
        return self::engine()->htmlLang($code ?? self::current());
    }

    /** ltr or rtl, from the language's writing system. */
    public static function direction(?string $code = null): string
    {
        return self::engine()->direction($code ?? self::current());
    }

    /** How this language's writing system is best set (line heights, headline size), or null. */
    public static function typography(?string $code = null): ?array
    {
        return self::engine()->typography($code ?? self::current());
    }

    /** The font the language needs, or null when the site's fonts are fine. */
    public static function font(?string $code = null): ?string
    {
        return self::engine()->find($code ?? self::current())?->font_family ?: null;
    }

    public static function short(string $code): string
    {
        return self::engine()->short($code);
    }

    /** Home page address of a language (the current one when not given). */
    public static function homeUrl(?string $code = null): string
    {
        $slug = self::slug($code ?? self::current());

        return $slug ? route('home.localized', ['locale' => $slug]) : route('home');
    }

    /**
     * Keeps a visitor in their language: a link to the English home page or
     * one of its sections (/, /#services, https://site/#services) points to
     * the same place on the translated home page. Other links stay as they are.
     */
    public static function url(string $href): string
    {
        if (! self::isTranslated()) {
            return $href;
        }

        $home = route('home');
        $target = self::homeUrl();

        foreach ([$home . '/#', $home . '#', '/#'] as $prefix) {
            if (str_starts_with($href, $prefix)) {
                return $target . '#' . substr($href, strlen($prefix));
            }
        }

        if (in_array($href, ['/', $home, $home . '/'], true)) {
            return $target;
        }

        // The Insights list (/insights, https://site/insights) in the same language.
        if (in_array(rtrim($href, '/'), ['/insights', $home . '/insights'], true)) {
            return self::insightsUrl();
        }

        return $href;
    }

    /**
     * Languages for the header menu, in order. Each says whether visitors can
     * see it, or only admins as a preview.
     *
     * @return Collection<int,array{code:string,name:string,short:string,url:string,public:bool}>
     */
    public static function menu(): Collection
    {
        return self::languages()->map(fn (Language $language): array => [
            'code' => $language->code,
            'name' => $language->native_name ?: $language->name,
            'short' => self::short($language->code),
            // The same page in that language (set by the page, e.g. an Insights story), else its home page.
            'url' => app()->bound('site.page_url') ? (app('site.page_url'))($language->code) : self::homeUrl($language->code),
            'public' => $language->code === self::source() || $language->is_public,
        ])->values();
    }

    public static function find(string $code): ?Language
    {
        return self::languages()->firstWhere('code', $code);
    }

    /** The Insights list in a language (the current one when not given). */
    public static function insightsUrl(?string $code = null): string
    {
        $slug = self::slug($code ?? self::current());

        return $slug ? route('insights.localized.index', ['locale' => $slug]) : route('insights.index');
    }

    /** One Insights story in a language (the current one when not given). The address keeps the English slug. */
    public static function insightUrl(\App\Models\Insight $insight, ?string $code = null): string
    {
        $slug = self::slug($code ?? self::current());

        return $slug
            ? route('insights.localized.show', ['locale' => $slug, 'insight' => $insight->slug])
            : route('insights.show', $insight);
    }

    /**
     * Opens a page in the language of its address (/bn/..., /zh-cn/...).
     * Visitors get "not found" until the language is shown on the website;
     * a signed-in admin sees it as a preview. Returns the Language when it is
     * a preview, else null.
     */
    public static function enter(string $slug): ?Language
    {
        $language = self::engine()->findBySlug($slug);

        abort_unless($language, 404);
        $code = $language->code;

        $preview = ! $language->is_public;
        abort_if($preview && ! request()->user()?->canAccessAdmin(), 404);

        app()->setLocale($code);

        return $preview ? $language : null;
    }

    /**
     * A date as people write it in the page's language, from Unicode CLDR (ICU):
     * 8 Dec 2026, ৮ ডিসেম্বর, ২০২৬, 2026年12月8日, 8 décembre 2026.
     */
    public static function date(\DateTimeInterface $date, ?string $code = null): string
    {
        $code ??= self::current();

        if ($code === self::source()) {
            return \Illuminate\Support\Carbon::instance($date)->format('j M Y');
        }

        $pattern = (new \IntlDatePatternGenerator($code))->getBestPattern('yMMMMd') ?: 'd MMMM y';
        $formatter = new \IntlDateFormatter($code, \IntlDateFormatter::NONE, \IntlDateFormatter::NONE, $date->getTimezone(), null, $pattern);

        return LocalDigits::apply((string) $formatter->format($date), $code);
    }

    /** Active languages, in order (from the translation engine). */
    private static function languages(): Collection
    {
        return self::engine()->active();
    }

    private static function engine(): Languages
    {
        return app(Languages::class);
    }
}
