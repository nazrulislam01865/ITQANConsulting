<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages that look like spam are kept (status "spam") with the reason, instead
 * of being emailed or thrown away, so a real enquiry can always be recovered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table): void {
            $table->string('spam_reason', 300)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('contact_submissions', function (Blueprint $table): void {
            $table->dropColumn('spam_reason');
        });
    }
};
