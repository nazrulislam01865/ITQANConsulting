<?php

namespace Itqan\EventThemes\Http;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Motion;
use Itqan\EventThemes\Models\ThemePreset;
use Itqan\EventThemes\Rules\ImageShape;
use Itqan\EventThemes\ThemeValues;

/**
 * The design part of the event and preset forms, built from the project's
 * areas: colours (colors[area][role]), images (images[area][slot], with
 * remove_images[area][slot]) and settings (settings[area][name]).
 */
class DesignForm
{
    /** @var list<string> files no longer used by the record just saved */
    private array $released = [];

    public function __construct(private readonly Areas $areas, private readonly Motion $motion)
    {
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $rules = [];
        $mimes = implode(',', (array) config('event-themes.images.mimes', ['jpg', 'jpeg', 'png', 'webp']));
        $maxKb = max(50, (int) config('event-themes.images.max_kb', 1024));

        // The festive effect: "" (preset's or none), "none" (an event's way to switch the preset's off), or a configured effect.
        $rules['ambient'] = ['nullable', 'string', 'in:none,' . implode(',', array_keys($this->motion->festiveEffects()))];

        foreach ($this->areas->all() as $key => $area) {
            foreach (array_keys($area['colors']) as $role) {
                $rules["colors.$key.$role"] = ['nullable', 'string', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'];
            }

            foreach ($this->slots($area) as $slot => $image) {
                $rules["images.$key.$slot"] = ['nullable', 'file', 'image', 'mimes:' . $mimes, 'max:' . $maxKb, new ImageShape((int) $image['width'], (int) $image['height'], mb_strtolower($area['label'] . ' ' . $image['label']))];
                $rules["remove_images.$key.$slot"] = ['nullable', 'boolean'];

                if (! empty($image['focus'])) {
                    $rules["settings.$key.{$slot}_focus"] = ['nullable', 'string', 'regex:/^(100|\d{1,2})% (100|\d{1,2})%$/'];
                }

                if (! empty($image['cover'])) {
                    $rules["settings.$key.{$slot}_strength"] = ['nullable', 'integer', 'between:0,100'];
                }
            }

            if ($area['strength']) {
                $rules["settings.$key.strength"] = ['nullable', 'integer', 'between:0,100'];
            }

            if ($area['art']) {
                $rules["settings.$key.art_side"] = ['nullable', 'in:' . implode(',', ThemeValues::SIDES)];
                $rules["settings.$key.art_strength"] = ['nullable', 'integer', 'between:0,100'];
            }
        }

        return $rules;
    }

    /** @return array<string,string> readable field names for error messages */
    public function attributes(): array
    {
        $names = [];

        foreach ($this->areas->all() as $key => $area) {
            foreach ($area['colors'] as $role => $color) {
                $names["colors.$key.$role"] = $area['label'] . ' › ' . $color['label'];
            }

            foreach ($this->slots($area) as $slot => $image) {
                $names["images.$key.$slot"] = $area['label'] . ' › ' . $image['label'];
                $names["settings.$key.{$slot}_focus"] = $area['label'] . ' › ' . $image['label'] . ' focus point';
                $names["settings.$key.{$slot}_strength"] = $area['label'] . ' › ' . $image['label'] . ' strength';
            }

            $names["settings.$key.strength"] = $area['label'] . ' › ' . ($area['strength']['label'] ?? 'strength');
            $names["settings.$key.art_strength"] = $area['label'] . ' › decoration strength';
        }

        return $names;
    }

    /**
     * The record's new values from the request. Uploads are stored; replaced
     * and removed files are deleted after saving, by cleanUp().
     *
     * @param array<string,mixed>|null $current
     * @return array<string,mixed>
     */
    public function values(Request $request, ?array $current): array
    {
        $current ??= [];
        $values = ['colors' => [], 'images' => [], 'settings' => []];
        $disk = (string) config('event-themes.images.disk', 'public');
        $folder = trim((string) config('event-themes.images.folder', 'event-themes'), '/');

        foreach ($this->areas->all() as $key => $area) {
            foreach (array_keys($area['colors']) as $role) {
                if ($hex = Areas::hex($request->input("colors.$key.$role"))) {
                    $values['colors'][$key][$role] = $hex;
                }
            }

            foreach ($this->slots($area) as $slot => $image) {
                $old = $current['images'][$key][$slot] ?? null;
                $file = $request->file("images.$key.$slot");

                if ($file instanceof UploadedFile) {
                    $values['images'][$key][$slot] = $file->store($folder, $disk);
                    if ($old) { $this->released[] = $old; }
                } elseif ($request->boolean("remove_images.$key.$slot")) {
                    if ($old) { $this->released[] = $old; }
                } elseif (is_string($old) && $old !== '') {
                    $values['images'][$key][$slot] = $old;
                }

                $focus = $request->input("settings.$key.{$slot}_focus");

                if (! empty($image['focus']) && is_string($focus) && $focus !== '') {
                    $values['settings'][$key][$slot . '_focus'] = $focus;
                }

                $strength = $request->input("settings.$key.{$slot}_strength");

                if (! empty($image['cover']) && is_numeric($strength)) {
                    $values['settings'][$key][$slot . '_strength'] = (int) $strength;
                }
            }

            foreach (['strength', 'art_strength'] as $name) {
                $value = $request->input("settings.$key.$name");

                if (is_numeric($value) && ($name === 'strength' ? $area['strength'] : $area['art'])) {
                    $values['settings'][$key][$name] = (int) $value;
                }
            }

            if ($area['art'] && in_array($request->input("settings.$key.art_side"), ThemeValues::SIDES, true)) {
                $values['settings'][$key]['art_side'] = $request->input("settings.$key.art_side");
            }
        }

        $ambient = $request->input('ambient');

        if (is_string($ambient) && $ambient !== '') {
            $values['ambient'] = $ambient;
        }

        return array_filter($values);
    }

    /** Deletes the files released while saving that no event or preset uses any more. */
    public function cleanUp(): void
    {
        foreach (array_unique($this->released) as $path) {
            self::deleteIfUnused($path);
        }

        $this->released = [];
    }

    public static function deleteIfUnused(string $path): void
    {
        // Stored file names are random, so the name alone finds every record using it.
        $name = '%' . basename($path) . '%';

        if (ThemeEvent::query()->where('values', 'like', $name)->exists() || ThemePreset::query()->where('values', 'like', $name)->exists()) {
            return;
        }

        Storage::disk((string) config('event-themes.images.disk', 'public'))->delete($path);
    }

    /** @return array<string,array<string,mixed>> the area's image slots, with its decoration as "art" */
    public function slots(array $area): array
    {
        $slots = $area['images'];

        if ($area['art']) {
            $slots['art'] = $area['art'] + ['focus' => false];
        }

        return $slots;
    }
}
