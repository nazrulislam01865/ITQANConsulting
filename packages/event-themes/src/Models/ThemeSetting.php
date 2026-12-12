<?php

namespace Itqan\EventThemes\Models;

use Illuminate\Database\Eloquent\Model;

/** Module settings changed in the admin (key => value). */
class ThemeSetting extends Model
{
    protected $table = 'event_theme_settings';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function value(string $key, ?string $default = null): ?string
    {
        return static::query()->find($key)?->value ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /** "Pause all event themes" in the admin: no event shows until it is turned back on. */
    public static function paused(): bool
    {
        return static::value('paused') === '1';
    }
}
