<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Hides the Insights section on the home page (Insights is in the top
 *   navigation). It can be shown again in Admin > Home Page.
 * - Points the hero video at the new ITQAN banner, only while it is still
 *   the earlier video (a link typed in admin is kept).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }

        DB::table('home_sections')->where('section_key', 'landing_insights')->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        $hero = DB::table('home_sections')->where('section_key', 'landing_hero')->first();

        if (! $hero) {
            return;
        }

        $settings = json_decode((string) $hero->settings, true) ?: [];

        if (in_array($settings['video'] ?? null, [null, '', '/images/landing/hero-laptop-work.mp4'], true)) {
            $settings['video'] = '/images/landing/itqan-banner.mp4';

            DB::table('home_sections')->where('id', $hero->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: both can be changed in Admin > Home Page.
    }
};
