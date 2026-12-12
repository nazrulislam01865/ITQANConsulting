<?php

namespace Itqan\EventThemes;

use Illuminate\Support\Facades\Storage;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemePreset;

/**
 * Reads an event's design: its own value, else its preset's, else nothing
 * (the site's normal design). Works the same for a preset on its own.
 */
class ThemeValues
{
    public const SIDES = ['start', 'end'];

    public function __construct(private readonly ThemeEvent|ThemePreset $source)
    {
    }

    public static function for(ThemeEvent|ThemePreset $source): self
    {
        return new self($source);
    }

    public function color(string $area, string $role): ?string
    {
        return $this->pick('colors', $area, $role, fn ($v) => Areas::hex($v));
    }

    /** Stored path of an image slot ("art" is the area's decoration image). */
    public function imagePath(string $area, string $slot): ?string
    {
        return $this->pick('images', $area, $slot, fn ($v) => is_string($v) && $v !== '' ? $v : null);
    }

    /** Public address of an image slot. A file that has gone missing falls back to the preset's, then to none. */
    public function imageUrl(string $area, string $slot): ?string
    {
        $disk = Storage::disk((string) config('event-themes.images.disk', 'public'));
        $candidates = [$this->source->values['images'][$area][$slot] ?? null];

        if ($this->source instanceof ThemeEvent && $this->source->preset) {
            $candidates[] = $this->source->preset->values['images'][$area][$slot] ?? null;
        }

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && $disk->exists($path)) {
                return $disk->url($path);
            }
        }

        return null;
    }

    public function setting(string $area, string $name): mixed
    {
        return $this->pick('settings', $area, $name, fn ($v) => $v === null || $v === '' ? null : $v);
    }

    /** 0–100, or null when not set. */
    public function strength(string $area, string $name = 'strength'): ?int
    {
        $value = $this->setting($area, $name);

        return is_numeric($value) ? max(0, min(100, (int) $value)) : null;
    }

    public function side(string $area): string
    {
        $side = $this->setting($area, 'art_side');

        return in_array($side, self::SIDES, true) ? $side : 'end';
    }

    /** "x% y%" focus point of an image slot, or null. */
    public function focus(string $area, string $slot): ?string
    {
        $focus = $this->setting($area, $slot . '_focus');

        return is_string($focus) && preg_match('/^(\d{1,3})% (\d{1,3})%$/', $focus, $m) && $m[1] <= 100 && $m[2] <= 100 ? $focus : null;
    }

    /**
     * The festive effect's key ("snow", "stars"...), or null for none. An event
     * value of "none" switches off the preset's effect; an empty value uses the preset's.
     */
    public function ambient(): ?string
    {
        $value = $this->source->values['ambient'] ?? null;

        if ($value === 'none') {
            return null;
        }

        if (is_string($value) && $value !== '') {
            return $value;
        }

        if ($this->source instanceof ThemeEvent && $this->source->preset) {
            $preset = $this->source->preset->values['ambient'] ?? null;

            return is_string($preset) && $preset !== '' && $preset !== 'none' ? $preset : null;
        }

        return null;
    }

    /** True when the value comes from the event itself, not from its preset. */
    public function isOwn(string $kind, string $area, string $name): bool
    {
        $own = $this->source->values[$kind][$area][$name] ?? null;

        return $own !== null && $own !== '';
    }

    /** The preset's value (for "from the preset" hints in the event form). */
    public function presetValue(string $kind, string $area, string $name): mixed
    {
        return $this->source instanceof ThemeEvent ? ($this->source->preset?->values[$kind][$area][$name] ?? null) : null;
    }

    private function pick(string $kind, string $area, string $name, callable $clean): mixed
    {
        $value = $clean($this->source->values[$kind][$area][$name] ?? null);

        if ($value === null && $this->source instanceof ThemeEvent && $this->source->preset) {
            $value = $clean($this->source->preset->values[$kind][$area][$name] ?? null);
        }

        return $value;
    }
}
