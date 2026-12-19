<?php

/*
|--------------------------------------------------------------------------
| Website translation: this website's settings for the translation engine
|--------------------------------------------------------------------------
|
| The engine itself is in packages/translation-engine; every setting it has,
| with its default, is in packages/translation-engine/config/translation.php.
| Only what differs for this website is written here.
|
*/

return [
    // What the translator is told it is translating.
    'prompt' => [
        'about' => 'the website of ITQAN Consulting, a business consulting and technology company in Bangladesh',
    ],

    // Content models marked with #[Translatable] (the header and footer menus).
    'models' => [
        App\Models\NavigationMenuItem::class,
        App\Models\FooterMenuItem::class,
        // The greeting bar of event themes (packages/event-themes)
        Itqan\EventThemes\Models\ThemeEvent::class,
    ],

    // Home page sections and items, site settings and Insights stories.
    'sources' => [
        App\Translation\ItqanSourceProvider::class,
    ],

    // Fixed wording of the page templates: config/ui_text.php, printed with @ui('group.name').
    'page_text' => [
        'config' => 'ui_text',
        'directive' => 'ui',
    ],

    'admin' => [
        'enabled' => true,
        'prefix' => 'admin/translations',
        'middleware' => ['web', App\Http\Middleware\EnsureAdminAuthenticated::class, Itqan\TranslationEngine\Http\Middleware\ReportTranslationChanges::class],
        'layout' => 'admin.layouts.app',
        'home' => '/admin',
        // ITQAN's admin.css styles the screens; tabs swap the layout's .content and
        // refresh the waiting counts in the left menu.
        'stylesheet' => false,
        'content_selector' => '.content',
        'menu_selector' => '.sidebar-nav',
    ],

    'locale' => [
        'reserved_slugs' => ['admin', 'api', 'login', 'logout', 'storage', 'assets', 'build', 'vendor', 'up', 'insights', 'about', 'services', 'works', 'catalog', 'contact', 'external-guest-map', 'event-themes'],
        'home_route' => 'home.localized',
    ],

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
