<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contact form APIs under the ITQAN API standard:
 * - each contact response remembers whether its notification email was sent,
 *   so a failed email is kept and sent again (not lost in a log file);
 * - Google reCAPTCHA and the e2a email API get their own api_integrations rows
 *   (health, circuit breaker, owner, alert address).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contact_submissions') && ! Schema::hasColumn('contact_submissions', 'email_status')) {
            Schema::table('contact_submissions', function (Blueprint $table): void {
                // pending, sent, failed or not_sent (no valid recipient)
                $table->string('email_status', 20)->nullable()->after('status');
                $table->unsignedSmallInteger('email_attempts')->default(0)->after('email_status');
                $table->string('email_error', 500)->nullable()->after('email_attempts');
                $table->string('email_correlation_id', 36)->nullable()->after('email_error');
                $table->timestamp('email_sent_at')->nullable()->after('email_correlation_id');
                $table->timestamp('email_last_tried_at')->nullable()->after('email_sent_at');

                $table->index('email_status');
            });
        }

        foreach ([
            'google_recaptcha' => ['Contact form spam check (Google reCAPTCHA)', 'google'],
            'e2a_email' => ['Contact form email (e2a)', 'e2a'],
        ] as $key => [$name, $provider]) {
            if (! DB::table('api_integrations')->where('key', $key)->exists()) {
                DB::table('api_integrations')->insert([
                    'key' => $key,
                    'name' => $name,
                    'provider' => $provider,
                    'enabled' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('api_integrations')->whereIn('key', ['google_recaptcha', 'e2a_email'])->delete();

        if (Schema::hasTable('contact_submissions') && Schema::hasColumn('contact_submissions', 'email_status')) {
            Schema::table('contact_submissions', function (Blueprint $table): void {
                $table->dropIndex(['email_status']);
                $table->dropColumn(['email_status', 'email_attempts', 'email_error', 'email_correlation_id', 'email_sent_at', 'email_last_tried_at']);
            });
        }
    }
};
