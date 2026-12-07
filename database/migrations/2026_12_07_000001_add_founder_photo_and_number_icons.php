<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Founder section redesign: a heading above the numbers and an icon on each
 * number card. Only empty values are filled, so admin edits stay as they are.
 * The photo needs no data: it falls back to the default in config/landing.php.
 */
return new class extends Migration
{
    /** number text => icon name */
    private const ICONS = [
        'Years in technology delivery' => 'briefcase-business',
        'BRAC ERP users' => 'users',
        'BRAC ERP locations' => 'map-pin',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('home_sections') || ! Schema::hasTable('home_section_items')) {
            return;
        }

        $section = DB::table('home_sections')->where('section_key', 'landing_founder')->first();

        if (! $section) {
            return;
        }

        $settings = json_decode((string) $section->settings, true) ?: [];

        if (trim((string) ($settings['stats_title'] ?? '')) === '') {
            $settings['stats_title'] = 'Experience in numbers';
            DB::table('home_sections')->where('id', $section->id)->update([
                'settings' => json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ]);
        }

        foreach (self::ICONS as $text => $icon) {
            DB::table('home_section_items')
                ->where('home_section_id', $section->id)
                ->where('item_type', 'stat')
                ->where('text', $text)
                ->where(fn ($query) => $query->whereNull('badge')->orWhere('badge', ''))
                ->update(['badge' => $icon, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: the heading and icons can be changed in Admin > Home Page.
    }
};
