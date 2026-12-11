<?php

/*
|--------------------------------------------------------------------------
| Outside APIs: shared reliability settings
|--------------------------------------------------------------------------
|
| Used by Itqan\ApiGateway\ApiClient, the one place the site calls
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
        // Contact form spam check. A visitor is waiting, so calls are short:
        // one quick retry, and the whole check ends within 10 seconds.
        // If Google cannot be reached the form is not accepted (fails closed).
        'google_recaptcha' => [
            'name' => 'Contact form spam check (Google reCAPTCHA)',
            'provider' => 'google',
            'allowed_hosts' => ['www.google.com', 'www.recaptcha.net'],
            'connect_timeout' => 3,
            'timeout' => (int) env('RECAPTCHA_TIMEOUT', 5),
            'retry_delays' => [1],
            'deadline' => 10,
            'max_retry_after' => 2,
            'circuit_failures' => 5,
            'circuit_cooldown' => 120,
        ],

        // Contact form sender reputation (StopForumSpam). A visitor is waiting,
        // so one short try, no retry. If it cannot be reached the message is
        // still accepted and the other spam checks apply (fails open).
        'stopforumspam' => [
            'name' => 'Contact form sender reputation (StopForumSpam)',
            'provider' => 'stopforumspam',
            'allowed_hosts' => ['api.stopforumspam.org'],
            'connect_timeout' => 2,
            'timeout' => 3,
            'retry_delays' => [],
            'deadline' => 4,
            'max_retry_after' => 0,
            'circuit_failures' => 5,
            'circuit_cooldown' => 300,
        ],

        // Contact form email (e2a mail API). Two quick retries; an email that
        // still fails is kept on the contact response and sent again later
        // by contact:retry-emails (every 15 minutes) or from the admin panel.
        'e2a_email' => [
            'name' => 'Contact form email (e2a)',
            'provider' => 'e2a',
            // This API is the "e2a" mailer: while the site sends mail through it, its failures are only logged.
            'mailer' => 'e2a',
            'allowed_hosts' => ['api.e2a.dev'],
            'timeout' => (int) env('E2A_TIMEOUT', 20),
            'retry_delays' => [2, 5],
            'deadline' => 45,
            'max_retry_after' => 10,
            'circuit_failures' => 5,
            'circuit_cooldown' => 300,
        ],
    ],
];
