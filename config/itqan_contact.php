<?php

return [
    'recipient_email' => env('CONTACT_INQUIRY_RECIPIENT', 'aminul@itqanconsulting.com'),

    // Extra spam filters on top of the CAPTCHA (App\Services\Frontend\ContactSpamGuard).
    // Messages that look like spam are kept in the admin "Spam" tab and are not emailed.
    'spam' => [
        'enabled' => filter_var(env('CONTACT_SPAM_FILTER', true), FILTER_VALIDATE_BOOL),
        // A person needs longer than this to fill the form in.
        'min_seconds' => max(0, (int) env('CONTACT_SPAM_MIN_SECONDS', 3)),
        // Throw-away email services. Add more in .env as a comma-separated list.
        'blocked_email_domains' => array_values(array_filter(array_unique(array_merge(
            [
                'pokamail.com', 'mailinator.com', 'guerrillamail.com', 'sharklasers.com', 'yopmail.com',
                '10minutemail.com', 'tempmail.com', 'temp-mail.org', 'trashmail.com', 'getnada.com',
                'dispostable.com', 'maildrop.cc', 'throwawaymail.com', 'fakeinbox.com',
            ],
            array_map('trim', explode(',', (string) env('CONTACT_SPAM_BLOCKED_DOMAINS', ''))),
        )))),
    ],

    'captcha' => [
        'enabled' => filter_var(env('CONTACT_CAPTCHA_ENABLED', false), FILTER_VALIDATE_BOOL),
        'site_key' => env('RECAPTCHA_SITE_KEY'),
        'secret_key' => env('RECAPTCHA_SECRET_KEY'),
        'verify_url' => env('RECAPTCHA_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify'),
        'timeout_seconds' => max(1, (int) env('RECAPTCHA_TIMEOUT_SECONDS', 5)),
        'expected_hostname' => env('RECAPTCHA_EXPECTED_HOSTNAME'),
    ],
];
