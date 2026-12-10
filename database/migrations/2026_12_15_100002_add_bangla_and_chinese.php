<?php

use Database\Seeders\LanguageSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * This website's languages: Bangla and Simplified Chinese next to English,
 * with their details from the translation engine's catalogue. Where they
 * exist already, only missing details are filled in; nothing else changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LanguageSeeder())->run();
    }

    public function down(): void
    {
        // Languages hold translations; they are not removed by a rollback.
    }
};
