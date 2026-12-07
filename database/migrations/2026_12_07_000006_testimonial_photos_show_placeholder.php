<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Testimonial cards with no uploaded photo now show the placeholder instead of
 * the picture shipped with the site. Uploaded photos are kept, and so are the
 * files on disk. The "Illustrative photo" note is cleared with the shipped photo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_section_items')) {
            return;
        }

        $items = DB::table('home_section_items')->where('item_type', 'testimonial')->get();

        foreach ($items as $item) {
            $settings = json_decode((string) $item->settings, true) ?: [];

            if (! empty($settings['image_path']) || empty($settings['default_image_path'])) {
                continue;
            }

            $settings['default_image_path'] = null;

            if (($settings['image_note'] ?? null) === 'Illustrative photo') {
                $settings['image_note'] = '';
            }

            DB::table('home_section_items')->where('id', $item->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: photos can be uploaded in Admin > Home Page > Testimonials.
    }
};
