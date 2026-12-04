<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The old home page design is gone from the site and the admin. Its sections
 * (home_* rows) are switched off, not deleted, so their content stays in the
 * database. The old /about, /services, /works, /catalog and /contact page
 * content (page_sections) and the work_orders table are also left untouched.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('home_sections')
            ->where('section_key', 'not like', 'landing_%')
            ->update(['is_active' => false]);
    }

    public function down(): void
    {
        DB::table('home_sections')
            ->where('section_key', 'not like', 'landing_%')
            ->update(['is_active' => true]);
    }
};
