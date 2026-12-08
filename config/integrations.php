<?php

/*
|--------------------------------------------------------------------------
| Outside APIs: shared reliability settings
|--------------------------------------------------------------------------
|
| Used by App\Services\Integrations\ApiClient, the one place the site calls
| outside APIs from (ITQAN API Integration Standard v2.0). Each API can
| override the defaults under 'integrations'. Keys are never kept here:
| each API reads its own key from .env in its own config file.
|
| The defaults follow the standard: 3 retries after the first try (so up
| to 4 calls), waits of 5, 15 and 45 seconds with some random spread, a
| 30-second limit per call and a limit for the whole operation.
|
*/

return [
    'defaults' => [
        'connect_timeout' => 5,
        'timeout' => 30,
        // Waits before retry 1, 2 and 3. The number of entries is the number of retries.
        'retry_delays' => [5, 15, 45],
        // Each wait is changed by up to ±25% so many jobs do not retry at the same moment.
        'jitter' => 0.25,
        // The whole operation, including all retries and waits, must end within this many seconds.
        'deadline' => 150,
        // A provider asking to wait longer than this is not waited for inside the job;
        // the work is kept and tried again later instead.
        'max_retry_after' => 60,
        // Circuit breaker: after this many failed calls in a row, calls stop for the cool-down.
        'circuit_failures' => 5,
        'circuit_cooldown' => 600,
        // The same alert is emailed at most once in this many minutes.
        'alert_every_minutes' => 60,
        // Call log rows older than this are deleted by api:prune-logs (run daily).
        'log_days' => 90,
    ],

    'integrations' => [
        'openai_translation' => [
            // The key is only ever sent to these hosts, and only over HTTPS.
            'allowed_hosts' => ['api.openai.com'],
            'timeout' => (int) env('TRANSLATION_API_TIMEOUT', 30),
        ],
    ],
];
