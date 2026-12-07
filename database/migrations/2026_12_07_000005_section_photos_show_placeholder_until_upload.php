<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Section photos with no upload now show the placeholder. The earlier migration
 * wrote the shipped picture into the stored settings, so a stored value that is
 * still exactly that shipped path is cleared here. Real uploads (home/landing/...)
 * are never changed, and no files are deleted.
 */
return new class extends Migration
{
    /** Section key => shipped picture that was written into its settings. */
    private const SHIPPED = [
        'landing_hero' => 'images/landing/hero-laptop-poster.jpg',
        'landing_process' => 'images/landing/office.jpg',
        'landing_testimonials' => 'images/landing/testimonial-collaboration.jpg',
        'landing_founder' => 'images/landing/testimonial-planning.jpg',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }

        foreach (self::SHIPPED as $key => $shipped) {
            $section = DB::table('home_sections')->where('section_key', $key)->first();

            if (! $section) {
                continue;
            }

            $settings = json_decode((string) $section->settings, true) ?: [];

            if (($settings['image'] ?? null) !== $shipped) {
                continue;
            }

            $settings['image'] = null;

            DB::table('home_sections')->where('id', $section->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: the photo can be chosen again in Admin > Home Page.
    }
};
