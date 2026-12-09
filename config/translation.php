<?php

/*
|--------------------------------------------------------------------------
| Website translation (English → Bangla and Simplified Chinese)
|--------------------------------------------------------------------------
|
| English is the original. Bangla and Chinese copies are made in the
| background, kept for good in the database and reviewed in
| Admin > Translations. Nothing here is ever called while a visitor
| browses the site.
|
| Environment values are read only in this file (the server runs
| config:cache). The API key never leaves the server: it is not written to
| logs, pages or admin screens.
|
*/

return [
    // Master switch for making new translations. While false, English edits are
    // still tracked, but nothing is queued and no translator is called.
    'enabled' => (bool) env('TRANSLATION_ENABLED', false),

    // "fake" makes clearly marked demo text for free, to try the workflow.
    // "openai" is the real translator (OpenAI Chat Completions, model below).
    'driver' => env('TRANSLATION_DRIVER', 'fake'),

    'source_locale' => 'en',

    'api' => [
        'key' => env('TRANSLATION_API_KEY'),
        'url' => env('TRANSLATION_API_URL', 'https://api.openai.com/v1/chat/completions'),
        'model' => env('TRANSLATION_API_MODEL'),
        // Time limits, retries, allowed hosts, circuit breaker and alerts:
        // config/integrations.php ('openai_translation'). Owner, alert email,
        // budget and prices: Admin > Translations > Translator.
    ],

    // Backup translator, used only when the main one (above) cannot be reached:
    // down, timing out, out of credit, key refused, or paused after repeated
    // failures. Not used when the main one is switched off in the admin, or for
    // a single text it translated badly. Empty driver = no backup (work waits).
    // "openai_compatible" = any AI with an OpenAI-style Chat Completions API
    // (same request and answer form); set its own key, address and model.
    // Its key is only sent to the host in TRANSLATION_FALLBACK_API_URL, over HTTPS.
    'fallback' => [
        'driver' => env('TRANSLATION_FALLBACK_DRIVER', ''),
        // Short name saved with each translation it makes, e.g. "deepseek".
        'name' => env('TRANSLATION_FALLBACK_NAME', 'fallback'),
        'key' => env('TRANSLATION_FALLBACK_API_KEY'),
        'url' => env('TRANSLATION_FALLBACK_API_URL'),
        'model' => env('TRANSLATION_FALLBACK_API_MODEL'),
    ],

    'queue' => [
        // Empty = the site's normal queue connection (QUEUE_CONNECTION).
        'connection' => env('TRANSLATION_QUEUE_CONNECTION') ?: null,
        'name' => env('TRANSLATION_QUEUE', 'translations'),
    ],

    // A job claims a request for this many seconds; an abandoned claim is picked up again after it.
    // Longer than the API deadline in config/integrations.php.
    'lease_seconds' => 240,

    // Languages whose writing has no capital letters. For these, the saved-translation
    // memory ignores capitals in the English ("Testimonials" = "TESTIMONIALS").
    // Do not add a language with capitals (French, Spanish...): their translation changes with them.
    'caseless_locales' => ['bn', 'zh-CN'],

    // Words the translator must keep exactly as written. Only used until the
    // glossary table exists: the glossary is edited in Admin > Translations > Glossary.
    'glossary' => [
        'ITQAN',
        'ITQAN Consulting',
        'PMP®',
        'BRAC',
        'ERP',
        'PMwaypoint',
        'pmwaypoint.com',
        'WhatsApp',
        'LinkedIn',
        'Facebook',
    ],
];
