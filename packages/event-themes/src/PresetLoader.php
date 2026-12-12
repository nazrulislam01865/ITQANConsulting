<?php

namespace Itqan\EventThemes;

use Itqan\EventThemes\Models\ThemePreset;

/**
 * Loads the presets written in config('event-themes.presets') into the
 * database. A preset that already exists is left as it is (it may have been
 * changed in the admin), unless $replace is true; its images are always kept.
 */
class PresetLoader
{
    /** @return array{added:int,updated:int} */
    public function load(bool $replace = false): array
    {
        $added = 0;
        $updated = 0;

        foreach ((array) config('event-themes.presets', []) as $key => $preset) {
            if (! is_string($key) || ! is_array($preset)) {
                continue;
            }

            $values = array_filter([
                'colors' => $this->colors((array) ($preset['colors'] ?? [])),
                'settings' => (array) ($preset['settings'] ?? []),
                'ambient' => is_string($preset['ambient'] ?? null) ? $preset['ambient'] : null,
            ]);

            $attributes = [
                'name' => (string) ($preset['name'] ?? $key),
                'description' => $preset['description'] ?? null,
                'message' => $preset['message'] ?? null,
                'icon' => $preset['icon'] ?? null,
            ];

            $existing = ThemePreset::query()->where('key', $key)->first();

            if (! $existing) {
                ThemePreset::query()->create(['key' => $key, 'values' => $values] + $attributes);
                $added++;
            } elseif ($replace) {
                $existing->fill($attributes);
                $existing->values = $values + array_filter(['images' => $existing->values['images'] ?? []]);
                $existing->save();
                $updated++;
            }
        }

        return ['added' => $added, 'updated' => $updated];
    }

    /** @return array<string,array<string,string>> only valid colours */
    private function colors(array $colors): array
    {
        $clean = [];

        foreach ($colors as $area => $roles) {
            foreach ((array) $roles as $role => $value) {
                if ($hex = Areas::hex($value)) {
                    $clean[(string) $area][(string) $role] = $hex;
                }
            }
        }

        return $clean;
    }
}
