<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ITQAN only has LinkedIn and WhatsApp for now. This fills in those two
 * links and hides Facebook and YouTube, but only where the link is still the
 * "#" placeholder, so anything already edited in Admin > Social links stays
 * as it is. Hidden links are kept, so they can be switched back on in admin.
 */
return new class extends Migration
{
    private const REAL_LINKS = [
        'linkedin' => 'https://www.linkedin.com/company/itqanconsulting-bd/',
        'whatsapp' => 'https://wa.me/8801742110660',
    ];

    private const NOT_YET = ['facebook', 'youtube'];

    public function up(): void
    {
        if (! Schema::hasTable('social_links')) {
            return;
        }

        foreach (self::REAL_LINKS as $platform => $url) {
            DB::table('social_links')
                ->where('platform', $platform)
                ->where(fn ($query) => $query->whereNull('url')->orWhereIn('url', ['', '#']))
                ->update(['url' => $url, 'updated_at' => now()]);
        }

        DB::table('social_links')
            ->whereIn('platform', self::NOT_YET)
            ->where(fn ($query) => $query->whereNull('url')->orWhereIn('url', ['', '#']))
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Nothing to undo: the links can be changed in Admin > Social links.
    }
};
