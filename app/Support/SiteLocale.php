<?php

namespace App\Support;

use App\Models\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The language a public page is shown in, and its web address.
 *
 * English lives at "/", the others at "/bn" and "/zh-cn". A language that is
 * not yet "shown on the website" (Admin > Translations) can only be opened by
 * a signed-in admin, as a preview.
 */
final class SiteLocale
{
    /** Address part => language code. */
    public const SLUGS = ['bn' => 'bn', 'zh-cn' => 'zh-CN'];

    /** Short label for the header button. */
    private const SHORT = ['en' => 'EN', 'bn' => 'বাং', 'zh-CN' => '中文'];

    /** For the <html lang> attribute. */
    private const HTML_LANG = ['en' => 'en', 'bn' => 'bn', 'zh-CN' => 'zh-Hans'];

    private static ?Collection $languages = null;

    public static function source(): string
    {
        return (string) config('translation.source_locale', 'en');
    }

    /** Code of the language this request is shown in (en, bn, zh-CN). */
    public static function current(): string
    {
        $code = app()->getLocale();

        return in_array($code, self::SLUGS, true) ? $code : self::source();
    }

    public static function isTranslated(): bool
    {
        return self::current() !== self::source();
    }

    public static function slug(string $code): ?string
    {
        $slug = array_search($code, self::SLUGS, true);

        return $slug === false ? null : $slug;
    }

    public static function htmlLang(?string $code = null): string
    {
        return self::HTML_LANG[$code ?? self::current()] ?? 'en';
    }

    public static function short(string $code): string
    {
        return self::SHORT[$code] ?? strtoupper($code);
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

        return in_array($href, ['/', $home, $home . '/'], true) ? $target : $href;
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
            'url' => self::homeUrl($language->code),
            'public' => $language->code === self::source() || $language->is_public,
        ])->values();
    }

    public static function find(string $code): ?Language
    {
        return self::languages()->firstWhere('code', $code);
    }

    /** Active languages, read once per request. */
    private static function languages(): Collection
    {
        if (self::$languages !== null && ! app()->runningUnitTests()) {
            return self::$languages;
        }

        try {
            $languages = Schema::hasTable('languages')
                ? Language::query()->where('is_active', true)->ordered()->get()
                : collect();
        } catch (Throwable) {
            $languages = collect();
        }

        return self::$languages = $languages->filter(
            fn (Language $language): bool => $language->code === self::source() || in_array($language->code, self::SLUGS, true)
        )->values();
    }
}
