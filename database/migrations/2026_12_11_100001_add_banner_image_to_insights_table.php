<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A story gets two pictures: the card image (image_path, 8:5, used in lists)
 * and an optional banner for the story page. Nothing is changed or removed
 * from existing stories; without a banner the story page uses the card image.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('insights', 'banner_image_path')) {
            Schema::table('insights', function (Blueprint $table): void {
                $table->string('banner_image_path')->nullable()->after('image_path');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('insights', 'banner_image_path')) {
            Schema::table('insights', function (Blueprint $table): void {
                $table->dropColumn('banner_image_path');
            });
        }
    }
};
