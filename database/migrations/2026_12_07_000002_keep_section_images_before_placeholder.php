<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Removing an image now shows the placeholder (images/placeholder.webp)
 * instead of bringing back a default. Before this change, a saved section with
 * no upload stored an empty value and showed its default picture. Those empty
 * values now get that picture written in, so every image on the site stays as
 * it is today. Uploaded images are not touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }

        foreach ((array) config('landing.sections', []) as $sectionKey => $definition) {
            $defaults = [];

            foreach (($definition['fields'] ?? []) as $key => $field) {
                if (($field['type'] ?? null) === 'image' && str_starts_with($key, 'settings.') && ! empty($field['default'])) {
                    $defaults[substr($key, strlen('settings.'))] = $field['default'];
                }
            }

            if (! $defaults) {
                continue;
            }

            foreach (DB::table('home_sections')->where('section_key', $sectionKey)->get(['id', 'settings']) as $section) {
                $settings = json_decode((string) $section->settings, true) ?: [];
                $changed = false;

                foreach ($defaults as $name => $path) {
                    if (array_key_exists($name, $settings) && trim((string) $settings[$name]) === '') {
                        $settings[$name] = $path;
                        $changed = true;
                    }
                }

                if ($changed) {
                    DB::table('home_sections')->where('id', $section->id)->update([
                        'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: the pictures written in are the same ones shown before.
    }
};
