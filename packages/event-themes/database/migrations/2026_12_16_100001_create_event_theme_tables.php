<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Event themes: presets (reusable starting designs) and events (a preset,
 * changes to it, and a time window). Colours, images and settings are JSON
 * keyed by area and role, so a new area never needs a migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_theme_presets', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->string('message', 300)->nullable();
            $table->string('icon', 30)->nullable();
            $table->json('values')->nullable();
            $table->timestamps();
        });

        Schema::create('event_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->foreignId('preset_id')->nullable()->constrained('event_theme_presets')->nullOnDelete();
            // Stored in UTC; typed and shown in config('event-themes.timezone').
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->boolean('is_enabled')->default(false);
            // Greeting bar
            $table->string('message', 300)->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('link_label', 80)->nullable();
            $table->string('icon', 30)->nullable();
            $table->boolean('bar_scroll')->default(false);
            $table->unsignedSmallInteger('bar_speed')->default(30);
            $table->boolean('bar_dismissible')->default(true);
            // Set when the admin saved colours that failed the contrast check and confirmed them.
            $table->timestamp('contrast_confirmed_at')->nullable();
            $table->json('values')->nullable();
            $table->timestamps();

            $table->index(['is_enabled', 'starts_at', 'ends_at']);
        });

        Schema::create('event_theme_settings', function (Blueprint $table): void {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_theme_settings');
        Schema::dropIfExists('event_themes');
        Schema::dropIfExists('event_theme_presets');
    }
};
