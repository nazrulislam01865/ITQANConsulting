<?php

use App\Jobs\Translation\DispatchPendingTranslations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Translation safety net: queues translation work that is due but has no job.
Schedule::job(new DispatchPendingTranslations())->everyFiveMinutes()->withoutOverlapping();

// Outside API call logs are kept for 90 days (config/integrations.php).
Schedule::command('api:prune-logs')->dailyAt('03:15')->withoutOverlapping();

// Contact form emails that failed are sent again (docs/API_STANDARD_EMAIL.md).
Schedule::command('contact:retry-emails')->everyFifteenMinutes()->withoutOverlapping();
