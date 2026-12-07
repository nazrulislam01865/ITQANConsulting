<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contact links: WhatsApp and Facebook now show as text links like LinkedIn.
 * - The Bangladesh number's label becomes "WhatsApp" (the link text), only if
 *   it is still the label added earlier.
 * - The Facebook link and text are filled in only when still empty.
 */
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

        if (isset($settings['phones']) && is_string($settings['phones'])) {
            $settings['phones'] = str_replace('Bangladesh (WhatsApp) | +880 1742 110660', 'WhatsApp | +880 1742 110660', $settings['phones']);
        }

        if (trim((string) ($settings['facebook_url'] ?? '')) === '') {
            $settings['facebook_url'] = 'https://www.facebook.com/share/1Deurc9eqD/?mibextid=wwXIfr';
        }

        if (trim((string) ($settings['facebook_text'] ?? '')) === '') {
            $settings['facebook_text'] = 'Facebook ↗';
        }

        DB::table('home_sections')->where('id', $section->id)->update([
            'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Nothing to undo: the links can be changed in Admin > Home Page > Contact.
    }
};
