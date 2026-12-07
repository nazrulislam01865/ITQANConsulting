<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * New two-layer header:
 * - adds the product site link to Admin > Header menu (shown in the top row),
 *   unless a PMwaypoint link is already there;
 * - turns on the Facebook link in Admin > Social links with ITQAN's page,
 *   only while it is still the empty "#" placeholder.
 */
return new class extends Migration
{
    private const FACEBOOK = 'https://www.facebook.com/share/1Deurc9eqD/?mibextid=wwXIfr';

    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('navigation_menu_items')
            && ! DB::table('navigation_menu_items')->where('url', 'like', '%pmwaypoint%')->exists()) {
            DB::table('navigation_menu_items')->insert([
                'label' => 'Our Product: PMwaypoint.com',
                'route_name' => null,
                'url' => 'https://pmwaypoint.com/',
                'sort_order' => 5,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if (Schema::hasTable('social_links')) {
            $facebook = DB::table('social_links')->where('platform', 'facebook')->first();

            if (! $facebook) {
                DB::table('social_links')->insert([
                    'platform' => 'facebook',
                    'label' => 'ITQAN on Facebook',
                    'url' => self::FACEBOOK,
                    'sort_order' => 20,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } elseif (in_array(trim((string) $facebook->url), ['', '#'], true)) {
                DB::table('social_links')->where('id', $facebook->id)->update([
                    'url' => self::FACEBOOK,
                    'is_active' => true,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo: both can be changed in the admin.
    }
};
