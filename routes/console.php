<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Contact form emails that failed are sent again (docs/API_STANDARD_EMAIL.md).
Schedule::command('contact:retry-emails')->everyFifteenMinutes()->withoutOverlapping();
