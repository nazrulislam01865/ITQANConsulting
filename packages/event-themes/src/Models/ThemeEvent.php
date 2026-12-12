<?php

namespace Itqan\EventThemes\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Itqan\EventThemes\Casts\UtcDateTime;
use Itqan\TranslationEngine\Attributes\Translatable;

/**
 * One scheduled event theme: a preset, the changes made to it, the greeting
 * bar and a time window. Times are UTC in the database.
 *
 * The greeting is translated when the project uses itqan/translation-engine
 * and lists this model in config('translation.models'); without the engine
 * the attribute below is never read.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property bool $is_enabled
 * @property array<string,mixed>|null $values
 */
#[Translatable(
    type: 'event_theme',
    group: 'event_themes',
    groupLabel: 'Event themes',
    editRoute: 'event-themes.events.index',
    fields: ['message' => 'announcement', 'link_label' => 'button_label'],
    label: 'Event themes › {name}',
    active: 'is_enabled',
)]
class ThemeEvent extends Model
{
    protected $table = 'event_themes';

    protected $fillable = [
        'name', 'slug', 'preset_id', 'starts_at', 'ends_at', 'is_enabled',
        'message', 'link_url', 'link_label', 'icon', 'bar_scroll', 'bar_speed', 'bar_dismissible',
        'contrast_confirmed_at', 'values',
    ];

    protected $casts = [
        'starts_at' => UtcDateTime::class,
        'ends_at' => UtcDateTime::class,
        'is_enabled' => 'boolean',
        'bar_scroll' => 'boolean',
        'bar_dismissible' => 'boolean',
        'bar_speed' => 'integer',
        'contrast_confirmed_at' => 'datetime',
        'values' => 'array',
    ];

    public function preset(): BelongsTo
    {
        return $this->belongsTo(ThemePreset::class, 'preset_id');
    }

    /** Enabled events whose window contains the given moment (now by default). */
    public function scopeLiveAt(Builder $query, ?CarbonImmutable $moment = null): Builder
    {
        $at = ($moment ?? CarbonImmutable::now())->utc()->format(UtcDateTime::FORMAT);

        return $query->where('is_enabled', true)->where('starts_at', '<=', $at)->where('ends_at', '>', $at);
    }

    /** Enabled events whose window overlaps [start, end). */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): Builder
    {
        return $query->where('is_enabled', true)
            ->where('starts_at', '<', $end->utc()->format(UtcDateTime::FORMAT))
            ->where('ends_at', '>', $start->utc()->format(UtcDateTime::FORMAT));
    }

    /** live, scheduled, ended or off. */
    public function status(?CarbonImmutable $moment = null): string
    {
        $now = $moment ?? CarbonImmutable::now();

        return match (true) {
            ! $this->is_enabled => 'off',
            $now->lt($this->starts_at) => 'scheduled',
            $now->gte($this->ends_at) => 'ended',
            default => 'live',
        };
    }

    public static function timezone(): string
    {
        return (string) config('event-themes.timezone', 'UTC') ?: 'UTC';
    }

    public function localStart(): CarbonImmutable
    {
        return $this->starts_at->setTimezone(self::timezone());
    }

    public function localEnd(): CarbonImmutable
    {
        return $this->ends_at->setTimezone(self::timezone());
    }

    /** Changes whenever the event or its preset is saved: busts the browser's copy of the theme stylesheet. */
    public function version(): string
    {
        return substr(md5(implode('|', [
            $this->id,
            $this->updated_at?->getTimestamp(),
            $this->preset?->updated_at?->getTimestamp(),
            json_encode(config('event-themes.areas')),
        ])), 0, 10);
    }
}
