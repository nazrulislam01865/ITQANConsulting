<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New default pictures for the Featured capabilities cards (the files Pritha sent,
 * resized to 960px webp in public/images/landing/capabilities).
 *
 * Only the default picture changes, and only where it is still the old stock
 * photo. A picture uploaded in Admin > Home Page stays on top as before, and
 * "Restore default" now brings back these new pictures.
 */
return new class extends Migration
{
    /** card title => [old default, new default] */
    private const IMAGES = [
        'AI exam review' => ['images/landing/testimonial-planning.jpg', 'images/landing/capabilities/ai-exam-review.webp'],
        'AI résumé assistant' => ['images/landing/office.jpg', 'images/landing/capabilities/ai-resume-assistant.webp'],
        'Task templates by phase' => ['images/landing/testimonial-collaboration.jpg', 'images/landing/capabilities/order-task-templates.webp'],
        'Location-stamped photos' => ['images/landing/fleet.jpg', 'images/landing/capabilities/fleetman-photos.webp'],
        'Voice task logging' => ['images/landing/agro.jpg', 'images/landing/capabilities/farm-voice-logging.webp'],
        'Geofenced photo capture' => ['images/landing/agro.jpg', 'images/landing/capabilities/farm-field-mapping.webp'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('home_section_items')) {
            return;
        }

        $items = DB::table('home_section_items')
            ->where('item_type', 'capability')
            ->whereIn('title', array_keys(self::IMAGES))
            ->get(['id', 'title', 'settings']);

        foreach ($items as $item) {
            [$old, $new] = self::IMAGES[$item->title];
            $settings = json_decode((string) $item->settings, true) ?: [];

            if (($settings['default_image_path'] ?? null) !== $old) {
                continue;
            }

            $settings['default_image_path'] = $new;
            DB::table('home_section_items')->where('id', $item->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: the pictures can be changed in Admin > Home Page.
    }
};
