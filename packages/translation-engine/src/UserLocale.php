<?php

namespace Itqan\TranslationEngine;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** The per-user language mode (config translation.locale.mode = "user"). */
class UserLocale
{
    public static function enabled(): bool
    {
        return config('translation.locale.mode', 'url') === 'user';
    }

    public static function column(): string
    {
        return (string) config('translation.locale.user_column', 'locale');
    }

    /** The user's saved language, if it is still one users may choose. */
    public static function for(?Authenticatable $user): ?string
    {
        if (! $user instanceof Model) {
            return null;
        }

        $code = $user->getAttribute(self::column());

        return is_string($code) && self::choosable($code) ? $code : null;
    }

    /** The source language, or an active language that is switched on for users. */
    public static function choosable(string $code): bool
    {
        if ($code === Languages::source()) {
            return true;
        }

        return (bool) app(Languages::class)->find($code)?->is_public;
    }

    /** @return array<string,string> code => native name, the languages a user may pick */
    public static function choices(): array
    {
        return app(Languages::class)->active()
            ->filter(fn ($language) => self::choosable($language->code))
            ->mapWithKeys(fn ($language) => [$language->code => $language->native_name ?: $language->name])
            ->all();
    }
}
