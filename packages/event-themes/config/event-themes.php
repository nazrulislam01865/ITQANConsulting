<?php

/*
|--------------------------------------------------------------------------
| Event themes: default settings
|--------------------------------------------------------------------------
|
| A website's normal design is its default theme. An event (Ramadan, Eid,
| Christmas, a product launch) changes some colours and images and can show
| a greeting bar, from its start time to its end time. Events start from a
| preset and change anything in it; an empty setting falls back to the
| preset, then to the normal design.
|
| A project overrides any top-level key in its own config/event-themes.php
| (php artisan vendor:publish --tag=event-themes-config). The module knows
| nothing about the project's pages: the project lists its page "areas"
| below, with the CSS selectors each colour applies to.
|
*/

return [
    // Master switch. False = no event is ever shown (the admin screens stay).
    'enabled' => (bool) env('EVENT_THEMES', true),

    // Times are typed and shown in this timezone and stored in UTC.
    'timezone' => env('EVENT_THEMES_TIMEZONE', 'UTC'),

    // How long the live event is remembered between page requests (seconds).
    // Never past the next start or end time, so a switch is always on the minute.
    'cache_seconds' => 60,
    'cache_store' => null,

    // Attribute put on the <html> tag while an event is shown: data-event-theme="ramadan-2027".
    'attribute' => 'data-event-theme',

    // CSS variables are named --{prefix}-{area}-{role}, e.g. --ev-header-background.
    'variable_prefix' => 'ev',

    /*
    | The greeting bar at the top of the page. Its colours are an area like the
    | others ("bar"); the project can change their labels and defaults below.
    */
    'bar' => [
        'enabled' => true,
        // Height in px; the project's CSS can read --event-bar-height to make room for it.
        'height' => 38,
        // Small icons the admin can pick (drawn by the module, no image files).
        'icons' => ['moon' => 'Crescent moon', 'star' => 'Star', 'lantern' => 'Lantern', 'gift' => 'Gift', 'tree' => 'Tree', 'sparkle' => 'Sparkle'],
        'colors' => [
            'background' => ['label' => 'Background', 'default' => '#08111f'],
            'text' => ['label' => 'Text', 'default' => '#f7f8fa'],
            'icon' => ['label' => 'Icon and link', 'default' => '#69d4ff'],
            'border' => ['label' => 'Bottom border', 'default' => null],
        ],
    ],

    /*
    | The event banner: one picture of the event's own, across the page under
    | the header (a sale, a launch, a greeting). It shows only when the event
    | has a picture, and links to the event's link when it has one. Sizes are
    | the shapes the admin must upload, so the picture is not cropped or stretched.
    */
    'banner' => [
        'enabled' => true,
        'desktop' => ['width' => 1920, 'height' => 480],
        'mobile' => ['width' => 900, 'height' => 600],
    ],

    /*
    | Page areas. Each key is a stable name (letters, numbers, underscores).
    |
    | 'label'  shown in the admin
    | 'group'  heading the area is listed under in the event form
    | 'help'   optional note under the label
    | 'colors' role => [
    |     'label'   => 'Background',
    |     'default' => '#08111f',   // the normal design's colour (placeholder and contrast check)
    |     'rules'   => ['.header' => 'background'],
    |                  // selector => property, or selector => [property => template],
    |                  // where {value} is replaced by the colour, e.g.
    |                  // ['.hero-shade' => ['background' => 'linear-gradient(90deg, {value}, transparent)']]
    |     'var'     => '--sky',     // optional: also sets an existing CSS variable of the site
    |   ]
    | 'images' slot => ['label' => ..., 'width' => 1920, 'height' => 1080, 'focus' => true, 'help' => ...]
    |          The site shows these itself (EventTheme::image('hero', 'desktop')).
    |          With 'cover' => '#services' the module itself fills that section's whole
    |          background with the picture (cropped to fit, behind the content), and
    |          the admin gets an "image strength" slider for it.
    | 'art'    one optional decoration drawn by the module behind the area's content:
    |          ['target' => '#services', 'label' => ..., 'width' => 800, 'height' => 800,
    |           'mode' => 'side' (one side, start or end) or 'pattern' (repeated), 'size' => 'min(40%, 520px)']
    | 'strength' optional slider: ['label' => 'Overlay strength', 'default' => 70]
    |          read in rules as var(--ev-{area}-strength-pct) (a percentage)
    |
    | The rules are written with the same selector weight as the site's own CSS
    | and loaded after it, so hover and active states keep working.
    */
    'areas' => [],

    // Text and background pairs checked when saving: [text "area.role", background "area.role", label].
    'contrast' => [],

    // Minimum contrast ratio (WCAG AA for normal text is 4.5).
    'contrast_minimum' => 4.5,

    /*
    | Ready-made presets, loaded with "php artisan event-themes:presets" or the
    | button in Admin > Event themes > Presets. key => [
    |   'name' => 'Ramadan', 'description' => ..., 'message' => 'Ramadan Mubarak',
    |   'icon' => 'moon', 'colors' => ['header' => ['background' => '#0c2927']],
    |   'settings' => ['hero' => ['strength' => 70], 'services' => ['art_side' => 'start']],
    | ]
    */
    'presets' => [],

    /*
    | Motion: small standard animations that are not tied to an event. List the
    | effects this website offers; the admin switches each on or off.
    |   key => ['label' =>, 'group' =>, 'kind' => underline|slide|grow|shine|reveal|scroll-shadow|progress,
    |            'targets' => 'css selectors', 'default' => true, 'help' => ...]
    | Only transform and opacity move, and nothing moves for visitors who ask
    | their device for less motion.
    */
    'motion' => [
        'enabled' => true,
        'speed' => 'normal',
        'effects' => [],
    ],

    /*
    | Festive effects: falling or twinkling decorations drawn over the page
    | during an event (a preset or event picks one). Each effect is only
    | settings: its shape, colours, how many, size and speed. A new effect is
    | a new entry here; shapes: dot, flake, star, petal, sparkle.
    |   'count' is for a 1280 px wide screen; visitors on phones see fewer.
    |   'size' and 'speed' are [min, max]; speed 1 is about 40 px a second.
    | Visitors who ask their device for less motion see no festive effect.
    | The admin turns the whole set, or each effect, off in Motion.
    */
    'festive' => [
        'enabled' => true,
        'density' => 'normal',
        'effects' => [
            'snow' => ['label' => 'Snowfall', 'help' => 'Soft white flakes drift down. Winter and Christmas.', 'shape' => 'flake', 'count' => 70, 'colors' => ['#ffffff', '#eaf6ff'], 'size' => [2, 5], 'speed' => [0.4, 1.1], 'sway' => true],
            'stars' => ['label' => 'Starry sky', 'help' => 'Small stars twinkle in place. Ramadan nights.', 'shape' => 'star', 'count' => 60, 'colors' => ['#fff6d5', '#cfe9ff', '#ffffff'], 'size' => [1.5, 3.5], 'speed' => [0, 0.05], 'twinkle' => true],
            'petals' => ['label' => 'Falling petals', 'help' => 'Soft petals drift, sway and turn. Spring and celebrations.', 'shape' => 'petal', 'count' => 22, 'colors' => ['#f7b6c8', '#ffd6e0', '#f2a0b9'], 'size' => [6, 10], 'speed' => [0.5, 1.0], 'sway' => true, 'spin' => true],
            'sparkles' => ['label' => 'Gold sparkles', 'help' => 'Gold glints drift and shimmer. Eid celebrations.', 'shape' => 'sparkle', 'count' => 26, 'colors' => ['#f5c95c', '#fff0b3'], 'size' => [4, 8], 'speed' => [0.05, 0.25], 'twinkle' => true],
        ],
    ],

    'images' => [
        'disk' => 'public',
        'folder' => 'event-themes',
        'max_kb' => 1024,
        'mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        // An upload may differ this much from the slot's shape (0.02 = 2%).
        'tolerance' => 0.02,
    ],

    'admin' => [
        'enabled' => true,
        'prefix' => 'admin/event-themes',
        'middleware' => ['web', 'auth'],
        // The page layout the screens extend. It must yield 'title' and 'content'.
        'layout' => 'event-themes::layout',
        'home' => '/admin',
    ],

    // Preview: an admin sees an event on the real site before it starts.
    'preview' => [
        // Where the preview opens (a URL path).
        'path' => '/',
        // How long a preview lasts in the admin's browser session (minutes).
        'minutes' => 120,
    ],

    // Address of the theme stylesheet (/event-themes/{event}.css).
    'css_prefix' => 'event-themes',
];
