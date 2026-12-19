<?php

/*
|--------------------------------------------------------------------------
| Translation engine: default settings
|--------------------------------------------------------------------------
|
| The project's source language is the original. Copies in other languages
| are made in the background, kept for good in the database and reviewed in
| the engine's admin screens. Nothing here is called while a visitor browses.
|
| A project overrides any top-level key in its own config/translation.php
| (php artisan vendor:publish --tag=translation-engine-config). Environment
| values are read only in this file, so config:cache works. Keys never leave
| the server: they are not written to logs, pages or admin screens.
|
*/

return [
    // Master switch for making new translations. While false, source edits are
    // still tracked, but nothing is queued and no translator is called.
    'enabled' => (bool) env('TRANSLATION_ENABLED', false),

    // "fake" makes clearly marked demo text for free, to try the workflow.
    // "openai" is the real translator (OpenAI Chat Completions, model below).
    'driver' => env('TRANSLATION_DRIVER', 'fake'),

    'source_locale' => env('TRANSLATION_SOURCE_LOCALE', 'en'),

    'api' => [
        'key' => env('TRANSLATION_API_KEY'),
        'url' => env('TRANSLATION_API_URL', 'https://api.openai.com/v1/chat/completions'),
        'model' => env('TRANSLATION_API_MODEL'),
        // Optional cheaper model for short texts (labels, buttons, menu items):
        // see 'cost.small_text_characters'. Empty = the main model for everything.
        'small_model' => env('TRANSLATION_API_SMALL_MODEL'),
        // Ask for answers in a strict JSON Schema (OpenAI structured outputs), so no
        // call is wasted on an answer that cannot be read. Turn off for a model without it.
        'structured_output' => (bool) env('TRANSLATION_API_STRUCTURED_OUTPUT', true),
        // Time limits, retries, allowed hosts, circuit breaker and alerts come from
        // the API gateway (config/integrations.php, key "openai_translation").
    ],

    // Backup translator, used only when the main one cannot be reached (down,
    // timing out, out of credit, key refused, or paused after repeated failures).
    // Empty driver = no backup (work waits). "openai_compatible" = any AI with an
    // OpenAI-style Chat Completions API. Its key is only sent to the host of its
    // own address, over HTTPS.
    'fallback' => [
        'driver' => env('TRANSLATION_FALLBACK_DRIVER', ''),
        'name' => env('TRANSLATION_FALLBACK_NAME', 'fallback'),
        'key' => env('TRANSLATION_FALLBACK_API_KEY'),
        'url' => env('TRANSLATION_FALLBACK_API_URL'),
        'model' => env('TRANSLATION_FALLBACK_API_MODEL'),
    ],

    // What the translator is told it is translating ("You translate ... from English").
    'prompt' => [
        'about' => env('TRANSLATION_PROMPT_ABOUT', 'a website'),
    ],

    'queue' => [
        // Empty = the project's normal queue connection (QUEUE_CONNECTION).
        'connection' => env('TRANSLATION_QUEUE_CONNECTION') ?: null,
        'name' => env('TRANSLATION_QUEUE', 'translations'),
    ],

    // A job claims a request for this many seconds; an abandoned claim is picked up
    // again after it. Longer than the API deadline of the gateway.
    'lease_seconds' => 240,

    /*
    | What is translated. Nothing about the project is written in the engine:
    | - 'models': Eloquent models marked with #[Translatable(...)]; the engine
    |   watches their saves and deletes.
    | - 'sources': classes implementing Contracts\SourceProvider, for content
    |   that needs code to describe (page builders, JSON settings, a CMS).
    | - 'page_text': fixed wording of the templates, from one config array
    |   ("group" => ["name" => [text, where it is shown]]). Printed with
    |   @ui('group.name') in Blade. Null = not used.
    */
    'models' => [],
    'sources' => [],
    'page_text' => [
        'config' => null,
        'directive' => 'ui',
        // @uit('group', 'Text as written'): key built from the text; the text itself
        // is shown when the key is not in the config. Null = not registered.
        'helper_directive' => 'uit',
    ],

    /*
    | Whole-page translation ("screen text"): nothing to wrap by hand.
    | The fixed text of every screen is found by "php artisan translation:scan"
    | (Blade templates, __() / trans() strings, flash messages), translated in
    | the background like any field, and swapped into each page on the server
    | (TranslatePage middleware, added to the web group). Livewire updates are
    | translated too, and a small script handles text added by JavaScript.
    | Mark anything that must stay as it is with translate="no", the class
    | "notranslate" or data-no-translate (names, codes, user data).
    */
    'auto' => [
        'enabled' => (bool) env('TRANSLATION_AUTO', false),
        // Folders translation:scan reads.
        'paths' => [resource_path('views'), app_path()],
        // Also find text while pages are shown in the source language:
        // 'scan' = never (only translation:scan adds text; safest, no user data),
        // 'auth' = on pages seen by signed-in users, 'always' = every page.
        // Text found this way may include data shown on the page (names...):
        // mark such parts translate="no".
        'discover' => env('TRANSLATION_AUTO_DISCOVER', 'scan'),
        // New texts noted per page at most, and the longest text taken.
        'discover_limit' => 100,
        'max_length' => 500,
        // Add the browser script (text added by JavaScript after the page loaded).
        'script' => true,
        // Run translation:scan with the five-minute schedule (picks up a deploy).
        'scan_on_schedule' => false,
        // Address patterns ($request->is) to leave alone, or to limit it to. The
        // engine's own admin screens are always left alone.
        'except' => [],
        'only' => [],
    ],

    // Field names that are never sent to a translator, even if marked by mistake
    // (personal data and secrets). Matched against the last part of the field name.
    'never_translate_fields' => ['email', 'phone', 'mobile', 'password', 'token', 'secret', 'api_key', 'ip', 'address_line'],

    // Words the translator must keep exactly as written. Only used until the
    // glossary table exists: after that the glossary is edited in the admin.
    'glossary' => [],

    // Admin screens. Access is the middleware below: give it the project's own
    // admin login (and, if wanted, a Gate check such as "can:manage-translations").
    'admin' => [
        'enabled' => true,
        'prefix' => 'admin/translations',
        'middleware' => ['web', 'auth'],
        // The page layout the screens extend. It must yield 'title' and 'content'.
        'layout' => 'translation-engine::layout',
        // Where "Back to admin" points (a URL path). Null or '' = no back link.
        'home' => '/admin',
        // Explanatory paragraphs at the top of each screen. False = hidden.
        'show_help' => true,
        // The engine's own neutral stylesheet (resources/css/admin.css). It takes its
        // colours from CSS variables (--brand, --text, --border, --background...) and
        // inherits the host's font. False = the project styles the screens itself.
        'stylesheet' => true,
        // Tabs and filters swap only this part of the page instead of reloading it.
        // The screens always wrap their output in .tr-content, so the default works
        // with any layout; a layout's own '.content' also works.
        'content_selector' => '.tr-content',
        // Menu whose links (and waiting counts) are refreshed after a swap, e.g.
        // '.sidebar-nav'. Null = not refreshed.
        'menu_selector' => null,
    ],

    // Public pages in other languages. Language slugs are the first part of the
    // address (/fr, /zh-cn). A slug may not be one of these words.
    'locale' => [
        // Where the language of a request comes from:
        // - 'url':  the first part of the address (/fr, /zh-cn). For public sites.
        // - 'user': the signed-in user's own choice, saved on the user (column below).
        //   Add the SetUserLocale middleware (alias "translation.user-locale") to the
        //   web group and post the choice to route('translation-engine.locale.update').
        'mode' => env('TRANSLATION_LOCALE_MODE', 'url'),
        // 'user' mode: the users-table column that holds the language code.
        'user_column' => 'locale',
        // 'user' mode: middleware of the route that saves the choice.
        'user_middleware' => ['web', 'auth'],
        'reserved_slugs' => ['admin', 'api', 'login', 'logout', 'storage', 'assets', 'build', 'vendor', 'up'],
        // Route name of a language's home page ({locale} = slug), for "View on site" links. Null = none.
        'home_route' => null,
    ],

    /*
    | Cost. Every setting lowers what the translator API is paid for.
    */
    'cost' => [
        // Wait this long after an edit before translating, so quick edits in a row
        // become one translation. 0 = translate at once.
        'debounce_seconds' => (int) env('TRANSLATION_DEBOUNCE_SECONDS', 60),
        // Short texts sent together in one API call (one set of instructions for all).
        // 1 = one text per call.
        'batch_size' => (int) env('TRANSLATION_BATCH_SIZE', 12),
        // A batch stops growing at this many characters of source text.
        'batch_characters' => 4000,
        // Texts at most this long go to the small model (api.small_model), if one is set.
        'small_text_characters' => 120,
        // The whole glossary is sent while it has at most this many terms, so the
        // instructions stay identical between calls (the API's prompt caching works
        // on an identical beginning). Above it, only the terms found in the text are sent.
        'full_glossary_terms' => 80,
        // Upper limit for the answer: this many tokens per source character, plus 200.
        'output_tokens_per_character' => 3,
    ],

    /*
    | Translation memory: approved translations reused for the same text, so the
    | API is not paid twice. By default each project keeps its own.
    |
    | 'shared' lets projects of the same client share one memory: each project
    | points 'connection' at the same database and uses the same 'scope' name.
    | Only checked, real translations are shared (never demo text); an entry
    | switched off in one project is not offered to the others. Run
    | "php artisan translation:shared-memory --install" once to make the table.
    | Leave it off for projects of different clients: one client's wording
    | would be reused for another.
    */
    'memory' => [
        'shared' => [
            'enabled' => (bool) env('TRANSLATION_SHARED_MEMORY', false),
            'connection' => env('TRANSLATION_SHARED_MEMORY_CONNECTION'),
            'table' => 'translation_shared_memory',
            'scope' => env('TRANSLATION_SHARED_MEMORY_SCOPE', ''),
        ],
    ],
];
