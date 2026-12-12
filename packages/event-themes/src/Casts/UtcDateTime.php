<?php

namespace Itqan\EventThemes\Casts;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * A time stored in UTC whatever the application's timezone, so an event
 * starts on the same minute after a server or config change.
 */
class UtcDateTime implements CastsAttributes
{
    public const FORMAT = 'Y-m-d H:i:s';

    public function get(Model $model, string $key, mixed $value, array $attributes): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::parse($value, 'UTC');
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $time = $value instanceof DateTimeInterface ? CarbonImmutable::instance($value) : CarbonImmutable::parse((string) $value, 'UTC');

        return $time->utc()->format(self::FORMAT);
    }

    public static function now(): string
    {
        return CarbonImmutable::now('UTC')->format(self::FORMAT);
    }
}
