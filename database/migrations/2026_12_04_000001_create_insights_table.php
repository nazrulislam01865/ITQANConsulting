<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insights', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 60)->default('Articles');
            $table->string('topic', 120)->nullable();
            $table->unsignedSmallInteger('reading_minutes')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->date('published_on')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'published_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('insights');
    }
};
