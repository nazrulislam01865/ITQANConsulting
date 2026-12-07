<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Phone numbers under Contact (Bangladesh and China). Only filled when still empty. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('home_sections')) {
            return;
        }

        $section = DB::table('home_sections')->where('section_key', 'landing_contact')->first();

        if (! $section) {
            return;
        }

        $settings = json_decode((string) $section->settings, true) ?: [];

        if (trim((string) ($settings['phones'] ?? '')) !== '') {
            return;
        }

        $settings['phones'] = "Bangladesh (WhatsApp) | +880 1742 110660\nChina | +86 177 2864 6728";

        DB::table('home_sections')->where('id', $section->id)->update([
            'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Nothing to undo: the numbers can be changed in Admin > Home Page > Contact.
    }
};
