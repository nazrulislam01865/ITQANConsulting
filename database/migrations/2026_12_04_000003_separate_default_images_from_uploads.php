<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Image fields used to hold either the prototype default (public/images/...)
 * or an admin upload. From now on the stored field holds only an upload and
 * the default is kept apart, so "Restore default" in /admin just clears the
 * upload:
 *   - landing sections: default declared in config/landing.php ('default'),
 *   - landing items:    settings.default_image_path,
 *   - insights:         default_image_path column.
 * Also drops the short-lived settings.removed_images marker.
 */
return new class extends Migration
{
    private const MARKER = 'removed_images';

    public function up(): void
    {
        if (! Schema::hasColumn('insights', 'default_image_path')) {
            Schema::table('insights', function (Blueprint $table): void {
                $table->string('default_image_path')->nullable()->after('image_path');
            });
        }

        foreach (DB::table('insights')->get(['id', 'image_path']) as $insight) {
            $path = (string) $insight->image_path;
            $changes = [];

            if ($this->isShipped($path)) {
                $changes = ['default_image_path' => $path, 'image_path' => null];
            } elseif ($path === '') {
                $changes = ['image_path' => null];
            }

            if ($changes) {
                DB::table('insights')->where('id', $insight->id)->update($changes);
            }
        }

        $sections = DB::table('home_sections')->where('section_key', 'like', 'landing_%')->get(['id', 'section_key', 'settings']);

        foreach ($sections as $section) {
            $settings = json_decode((string) $section->settings, true) ?: [];
            unset($settings[self::MARKER]);

            foreach (config('landing.sections.' . $section->section_key . '.fields', []) as $key => $field) {
                $name = substr($key, strlen('settings.'));
                if (($field['type'] ?? null) === 'image' && str_starts_with($key, 'settings.')
                    && ($settings[$name] ?? null) === ($field['default'] ?? false)) {
                    $settings[$name] = null;
                }
            }

            DB::table('home_sections')->where('id', $section->id)->update(['settings' => json_encode($settings)]);
        }

        $items = DB::table('home_section_items')->whereIn('home_section_id', $sections->pluck('id'))->get(['id', 'settings']);

        foreach ($items as $item) {
            $settings = json_decode((string) $item->settings, true) ?: [];
            $before = $settings;
            unset($settings[self::MARKER]);

            if ($this->isShipped((string) ($settings['image_path'] ?? ''))) {
                $settings['default_image_path'] ??= $settings['image_path'];
                $settings['image_path'] = null;
            }

            if ($settings !== $before) {
                DB::table('home_section_items')->where('id', $item->id)->update(['settings' => json_encode($settings)]);
            }
        }
    }

    public function down(): void
    {
        $sections = DB::table('home_sections')->where('section_key', 'like', 'landing_%')->get(['id', 'section_key', 'settings']);

        foreach ($sections as $section) {
            $settings = json_decode((string) $section->settings, true) ?: [];
            foreach (config('landing.sections.' . $section->section_key . '.fields', []) as $key => $field) {
                $name = substr($key, strlen('settings.'));
                if (isset($field['default']) && empty($settings[$name])) {
                    $settings[$name] = $field['default'];
                }
            }
            DB::table('home_sections')->where('id', $section->id)->update(['settings' => json_encode($settings)]);
        }

        foreach (DB::table('home_section_items')->whereIn('home_section_id', $sections->pluck('id'))->get(['id', 'settings']) as $item) {
            $settings = json_decode((string) $item->settings, true) ?: [];
            if (! empty($settings['default_image_path'])) {
                $settings['image_path'] = ($settings['image_path'] ?? null) ?: $settings['default_image_path'];
                unset($settings['default_image_path']);
                DB::table('home_section_items')->where('id', $item->id)->update(['settings' => json_encode($settings)]);
            }
        }

        DB::table('insights')->whereNull('image_path')->update(['image_path' => DB::raw('default_image_path')]);

        Schema::table('insights', function (Blueprint $table): void {
            $table->dropColumn('default_image_path');
        });
    }

    private function isShipped(string $path): bool
    {
        return str_starts_with(ltrim($path, '/'), 'images/');
    }
};
