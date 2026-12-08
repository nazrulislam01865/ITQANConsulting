<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            LanguageSeeder::class,
            ItqanWebsiteSeeder::class,
            LandingPageSeeder::class,
            InsightSeeder::class,
            ItqanExternalGuestMapSeeder::class,
            StarPmAminulSeeder::class,
        ]);
    }
}
