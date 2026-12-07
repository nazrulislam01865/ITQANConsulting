<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Takes the China number off Contact. Other numbers typed in admin are left as they are. */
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
        $lines = preg_split('/\r\n|\r|\n/', (string) ($settings['phones'] ?? ''));
        $kept = array_values(array_filter($lines, fn ($line) => ! str_contains(preg_replace('/\D/', '', $line), '8617728646728')));

        if (count($kept) === count($lines)) {
            return;
        }

        $settings['phones'] = implode("\n", $kept);

        DB::table('home_sections')->where('id', $section->id)->update([
            'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Nothing to undo: numbers can be added again in Admin > Home Page > Contact.
    }
};
