<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Platforms & technologies tiles now show line icons (config/platform-icons.php)
 * instead of text symbols. A tile's Icon box changes only while it still holds
 * the original symbol, so anything typed in the admin stays as it is.
 */
return new class extends Migration
{
    /** tile title => [original symbol, icon name] */
    private const ICONS = [
        'Web apps' => ['</>', 'code'],
        'Mobile apps' => ['▯', 'phone'],
        'E-commerce' => ['↗', 'cart'],
        'ERP & data' => ['⌘', 'database'],
        'Integrations' => ['⇄', 'workflow'],
        'Hosting' => ['◇', 'server'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('home_section_items')) {
            return;
        }

        foreach (self::ICONS as $title => [$symbol, $icon]) {
            DB::table('home_section_items')
                ->where('item_type', 'platform')
                ->where('title', $title)
                ->where('badge', $symbol)
                ->update(['badge' => $icon, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (self::ICONS as $title => [$symbol, $icon]) {
            DB::table('home_section_items')
                ->where('item_type', 'platform')
                ->where('title', $title)
                ->where('badge', $icon)
                ->update(['badge' => $symbol, 'updated_at' => now()]);
        }
    }
};
