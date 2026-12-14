<?php

/*
|--------------------------------------------------------------------------
| Event themes: this website's settings
|--------------------------------------------------------------------------
|
| The module is in packages/event-themes; every setting it has, with its
| default, is in packages/event-themes/config/event-themes.php. Only what is
| particular to this website is written here: its page areas (from the
| ITQAN event theme guide), the CSS selectors each colour changes, the
| readability pairs, and the three ready-made presets.
|
| Selectors are the site's own (public/assets/css/site/*.css). The module
| writes them with the same weight as the site's CSS, after it, and only
| while an event shows: the normal design is never changed.
|
*/

$radial = fn (string $at, string $fade, string $base) => ['background' => "radial-gradient(ellipse at {$at}, {value}, transparent {$fade}), {$base}"];

return [
    'timezone' => 'Asia/Dhaka',

    'admin' => [
        'enabled' => true,
        'prefix' => 'admin/event-themes',
        'middleware' => ['web', App\Http\Middleware\EnsureAdminAuthenticated::class],
        'layout' => 'admin.layouts.app',
        'home' => '/admin',
    ],

    // Standard site-wide animations (Admin > Event themes > Motion). Selectors are this website's own.
    'motion' => [
        'effects' => [
            'header_shadow' => ['label' => 'Header shadow on scroll', 'group' => 'Header', 'kind' => 'scroll-shadow', 'targets' => '.header', 'help' => 'A soft shadow appears under the header once the page is scrolled.'],
            'header_link_underline' => ['label' => 'Header link underline', 'group' => 'Header', 'kind' => 'underline', 'targets' => '.top-link > span', 'help' => 'A line draws under the top links (product, Insights) on hover.'],
            'button_shine' => ['label' => 'Button sheen on hover', 'group' => 'Buttons', 'kind' => 'shine', 'targets' => '.button'],
            'footer_reveal' => ['label' => 'Footer columns rise into view', 'group' => 'Footer', 'kind' => 'reveal', 'targets' => '.footer-columns > *'],
            'footer_link_underline' => ['label' => 'Footer link underline', 'group' => 'Footer', 'kind' => 'underline', 'targets' => '.footer-column a, .footer-bottom a'],
            'footer_link_slide' => ['label' => 'Footer links slide on hover', 'group' => 'Footer', 'kind' => 'slide', 'targets' => '.footer-column a', 'default' => false, 'help' => 'Use this instead of the underline if you prefer a slide.'],
            'footer_social_grow' => ['label' => 'Social icons grow on hover', 'group' => 'Footer', 'kind' => 'grow', 'targets' => '.footer-socials .social-link'],
        ],
    ],

    'areas' => [
        /* Buttons -------------------------------------------------------- */
        'button' => [
            'label' => 'Primary button',
            'group' => 'Buttons',
            'help' => 'The booking button in the header, the contact buttons and the form’s Send button.',
            'colors' => [
                'fill' => ['label' => 'Fill', 'default' => '#18b8ff', 'rules' => ['.button.blue, .button.navcta, .button.nav-menu-cta' => 'background']],
                'text' => ['label' => 'Text', 'default' => '#050713', 'rules' => ['.button.blue, .button.navcta, .button.nav-menu-cta' => 'color']],
                'hover' => ['label' => 'Hover fill', 'default' => null, 'rules' => ['.button.blue:hover, .button.navcta:hover, .button.nav-menu-cta:hover' => 'background']],
            ],
        ],
        'secondary' => [
            'label' => 'Secondary button',
            'group' => 'Buttons',
            'help' => 'The outlined and light buttons (for example the second button in the hero).',
            'colors' => [
                'fill' => ['label' => 'Fill', 'default' => '#08111f', 'rules' => ['.button.outline, .button.light:not(.navcta):not(.nav-menu-cta)' => 'background']],
                'text' => ['label' => 'Text', 'default' => '#ffffff', 'rules' => ['.button.outline, .button.light:not(.navcta):not(.nav-menu-cta)' => 'color']],
                'border' => ['label' => 'Border', 'default' => null, 'rules' => ['.button.outline, .button.light:not(.navcta):not(.nav-menu-cta)' => ['box-shadow' => 'inset 0 0 0 1px {value}']]],
                'hover' => ['label' => 'Hover fill', 'default' => null, 'rules' => ['.button.outline:hover, .button.light:not(.navcta):not(.nav-menu-cta):hover' => 'background']],
            ],
        ],

        /* Text, links and page backgrounds ---------------------------------- */
        'text_dark' => [
            'label' => 'Text on dark areas',
            'group' => 'Text, links and page backgrounds',
            'help' => 'Changes the site’s shared colours, so every dark section follows.',
            'colors' => [
                'text' => ['label' => 'Headings and text', 'default' => '#f7f8fa', 'var' => '--white'],
                'muted' => ['label' => 'Muted text', 'default' => '#aeb6c5', 'var' => '--muted'],
                'highlight' => ['label' => 'Highlight and links', 'default' => '#69d4ff', 'var' => '--sky'],
                'accent' => ['label' => 'Accent (lines, focus ring)', 'default' => '#18b8ff', 'var' => '--blue'],
            ],
        ],
        'text_light' => [
            'label' => 'Text on light areas',
            'group' => 'Text, links and page backgrounds',
            'colors' => [
                'text' => ['label' => 'Headings and text', 'default' => '#08111f', 'rules' => ['.paper, .about-section, .founder-card' => 'color']],
                'muted' => ['label' => 'Muted text', 'default' => '#4b5969', 'var' => '--text-soft'],
                'link' => ['label' => 'Links', 'default' => '#005e8b', 'var' => '--link-dark'],
            ],
        ],
        'surfaces' => [
            'label' => 'Page backgrounds',
            'group' => 'Text, links and page backgrounds',
            'help' => 'The plain backgrounds behind the sections. The decoration is a repeated pattern on the dark sections that have no decoration of their own (How we work, the clarity check, the founder).',
            'colors' => [
                'dark' => ['label' => 'Dark sections', 'default' => '#08111f', 'var' => '--navy'],
                'deepest' => ['label' => 'Darkest sections', 'default' => '#050713', 'var' => '--ink'],
                'light' => ['label' => 'Light sections', 'default' => '#f5f3ee', 'var' => '--paper'],
            ],
            'art' => ['target' => '#approach, .clarity, .founder-section', 'label' => 'Site background pattern', 'width' => 600, 'height' => 600, 'mode' => 'pattern', 'size' => '300px'],
        ],

        /* Header, navigation and hero banner ---------------------------------- */
        'header' => [
            'label' => 'Main header',
            'group' => 'Header, navigation and hero banner',
            'colors' => [
                'background' => ['label' => 'Background', 'default' => '#050713', 'rules' => ['.header, .lang-list, .header-tools' => 'background']],
                'link' => ['label' => 'Links', 'default' => '#e3e8ef', 'rules' => ['.top-link, .lang-toggle, .header-socials a, .menu' => 'color']],
                'hover' => ['label' => 'Hover', 'default' => '#f7f8fa', 'rules' => ['.top-link:hover, .lang-toggle:hover, .lang-toggle[aria-expanded="true"], .header-socials a:hover' => 'color']],
                'icon' => ['label' => 'Icons', 'default' => '#69d4ff', 'rules' => ['.top-link .nav-icon, .top-link strong, .lang-list a .icon' => 'color']],
                'border' => ['label' => 'Bottom border', 'default' => null, 'rules' => ['.header-sub' => 'border-top-color']],
            ],
            'images' => [
                'logo' => ['label' => 'Event logo', 'width' => 312, 'height' => 92, 'help' => 'An approved light version of the logo, the same shape as the normal one (312 × 92 px). It is shown as it is, not turned white.'],
            ],
        ],
        'menu' => [
            'label' => 'Section menu (second header row)',
            'group' => 'Header, navigation and hero banner',
            'colors' => [
                'background' => ['label' => 'Background', 'default' => '#050713', 'rules' => ['.header-sub' => 'background']],
                'link' => ['label' => 'Links', 'default' => '#d7dce5', 'rules' => ['.sub-nav a' => 'color']],
                'hover' => ['label' => 'Hover and selected', 'default' => '#f7f8fa', 'rules' => ['.sub-nav a:hover, .sub-nav a.is-active' => 'color']],
                'underline' => ['label' => 'Line under the selected link', 'default' => '#18b8ff', 'rules' => ['.sub-nav a::after' => 'background']],
                'icon' => ['label' => 'Icons', 'default' => '#69d4ff', 'rules' => ['.sub-nav a .nav-icon' => 'color']],
                'border' => ['label' => 'Bottom border', 'default' => null, 'rules' => ['.header-sub' => 'border-bottom-color']],
            ],
        ],
        'hero' => [
            'label' => 'Hero banner',
            'group' => 'Header, navigation and hero banner',
            'help' => 'With an event image, the picture replaces the hero video until the event ends.',
            'colors' => [
                'background' => ['label' => 'Background (without a picture)', 'default' => '#101d2d', 'rules' => ['.hero' => 'background']],
                'overlay' => ['label' => 'Overlay', 'default' => '#050713', 'rules' => ['.hero-shade' => ['background' => 'linear-gradient(90deg, {value} 0%, color-mix(in srgb, {value} var(--ev-hero-strength-pct, 70%), transparent) 46%, transparent 100%), linear-gradient(0deg, color-mix(in srgb, {value} 60%, transparent), transparent 44%)']]],
                'headline' => ['label' => 'Headline', 'default' => '#f7f8fa', 'rules' => ['.hero h1' => 'color']],
                'highlight' => ['label' => 'Highlighted word', 'default' => '#69d4ff', 'rules' => ['.hero h1 em' => 'color']],
                'label' => ['label' => 'Small label', 'default' => '#69d4ff', 'rules' => ['.hero .eyebrow, .hero-note small' => 'color']],
                'text' => ['label' => 'Text', 'default' => '#dde3eb', 'rules' => ['.hero-deck' => 'color']],
                'icon' => ['label' => 'Round icon', 'default' => '#69d4ff', 'rules' => ['.note-icon' => 'background']],
            ],
            'images' => [
                'desktop' => ['label' => 'Desktop image', 'width' => 1920, 'height' => 1080, 'focus' => true, 'help' => 'Keep the left side calm: the headline sits there.'],
                'mobile' => ['label' => 'Mobile image', 'width' => 900, 'height' => 1200, 'focus' => true, 'help' => 'Optional. Without it, phones show the desktop image.'],
            ],
            'strength' => ['label' => 'Overlay strength', 'default' => 70],
        ],
        'strip' => [
            'label' => 'Strip under the hero',
            'group' => 'Header, navigation and hero banner',
            'colors' => [
                'background' => ['label' => 'Strip', 'default' => '#18b8ff', 'rules' => ['.ticker' => 'background']],
                'text' => ['label' => 'Text', 'default' => '#050713', 'rules' => ['.ticker' => 'color']],
                'icon' => ['label' => 'Moving icons', 'default' => '#050713', 'rules' => ['.ticker b' => 'color']],
            ],
        ],

        /* Page sections ------------------------------------------------------- */
        'services' => [
            'label' => 'Our services',
            'group' => 'Page sections',
            'colors' => [
                'background' => ['label' => 'Section background', 'default' => '#f5f3ee', 'rules' => ['#services' => 'background']],
                'card' => ['label' => 'Cards', 'default' => '#fbfaf7', 'rules' => ['.pale' => 'background']],
                'border' => ['label' => 'Card borders', 'default' => '#e3e5e5', 'rules' => ['.pale' => 'border-color']],
                'icon_background' => ['label' => 'Icon background', 'default' => '#d7f2ff', 'rules' => ['.service-icon' => 'background']],
                'icon' => ['label' => 'Icons', 'default' => '#004872', 'rules' => ['.service-icon' => 'color']],
            ],
            'images' => [
                'background' => ['label' => 'Background image', 'width' => 1920, 'height' => 1080, 'focus' => true, 'cover' => '#services', 'help' => 'Fills the whole section background, cropped to fit. Cards and text stay on top, so choose a calm picture.'],
            ],
            'art' => ['target' => '#services', 'label' => 'Pattern beside the cards', 'width' => 800, 'height' => 1200],
        ],
        'products' => [
            'label' => 'Our products',
            'group' => 'Page sections',
            'colors' => [
                'glow' => ['label' => 'Background glow', 'default' => '#133451', 'rules' => ['.products-home' => $radial('93% 15%', '58%', 'var(--navy)')]],
                'panel' => ['label' => 'Product panel', 'default' => '#111f31', 'rules' => ['.dark .detail-card' => 'background']],
                'label' => ['label' => 'Labels', 'default' => '#69d4ff', 'rules' => ['.dark .detail-card .eyebrow' => 'color']],
                'link' => ['label' => 'Product name link', 'default' => '#8fe0ff', 'rules' => ['.product-name .textlink, .dark .product-name .textlink' => 'color']],
            ],
            'art' => ['target' => '.products-home', 'label' => 'Glow or image on the end side', 'width' => 800, 'height' => 1200],
        ],
        'work' => [
            'label' => 'Selected work',
            'group' => 'Page sections',
            'help' => 'Project pictures stay as they are.',
            'colors' => [
                'background' => ['label' => 'Section background', 'default' => '#f5f3ee', 'rules' => ['#work' => 'background']],
                'card' => ['label' => 'Project cards', 'default' => '#fbfaf7', 'rules' => ['#work .project' => 'background']],
                'border' => ['label' => 'Card borders', 'default' => '#e2e5e5', 'rules' => ['#work .project' => 'border-color']],
                'category' => ['label' => 'Categories', 'default' => '#005e8b', 'rules' => ['.project-category' => 'color']],
                'controls' => ['label' => 'Arrow buttons', 'default' => '#08111f', 'rules' => ['#work .carousel-controls button' => 'color, border-color']],
            ],
            'images' => [
                'background' => ['label' => 'Background image', 'width' => 1920, 'height' => 1080, 'focus' => true, 'cover' => '#work', 'help' => 'Fills the whole section background, cropped to fit. Project cards and text stay on top, so choose a calm picture.'],
            ],
            'art' => ['target' => '#work', 'label' => 'Motif around the cards', 'width' => 800, 'height' => 1200],
        ],
        'capabilities' => [
            'label' => 'Featured capabilities',
            'group' => 'Page sections',
            'help' => 'Product screens get no texture.',
            'colors' => [
                'glow' => ['label' => 'Background glow', 'default' => '#113652', 'rules' => ['.capability-section' => $radial('top right', '48%', 'var(--navy)')]],
                'card' => ['label' => 'Cards', 'default' => '#0f1e30', 'rules' => ['.capability-card' => 'background']],
                'border' => ['label' => 'Card borders', 'default' => '#36516b', 'rules' => ['.capability-card' => 'border-color']],
                'filter' => ['label' => 'Filter buttons', 'default' => '#111f31', 'rules' => ['.capability-filters button' => 'background']],
                'active' => ['label' => 'Selected filter', 'default' => '#69d4ff', 'rules' => ['.capability-filters button:hover, .capability-filters [aria-pressed="true"]' => 'background, border-color']],
                'controls' => ['label' => 'Arrow buttons', 'default' => '#11263b', 'rules' => ['.capability-controls button' => 'background']],
            ],
            'art' => ['target' => '.capability-section', 'label' => 'Texture on one edge', 'width' => 800, 'height' => 1200],
        ],
        'technology' => [
            'label' => 'Technology and AI',
            'group' => 'Page sections',
            'help' => 'Technology logos keep their own colours.',
            'colors' => [
                'glow' => ['label' => 'Background glow', 'default' => '#123354', 'rules' => ['.technology' => $radial('20% 100%', '60%', 'var(--ink)')]],
                'tile' => ['label' => 'Tool tiles', 'default' => '#14283d', 'rules' => ['.tech-tiles > div' => 'background']],
                'tile_border' => ['label' => 'Tile borders', 'default' => '#31516e', 'rules' => ['.tech-tiles > div' => 'border-color']],
                'icon' => ['label' => 'Tile icons', 'default' => '#1e4460', 'rules' => ['.tech-tiles > div > span' => 'background']],
                'open' => ['label' => 'Open accordion item', 'default' => null, 'rules' => ['.tech-practice details[open]' => 'border-color', '.tech-practice details[open] summary' => 'color']],
            ],
            'art' => ['target' => '.technology', 'label' => 'Glow or pattern at the bottom start', 'width' => 800, 'height' => 1200],
        ],
        'process' => [
            'label' => 'How we work',
            'group' => 'Page sections',
            'colors' => [
                'numbers' => ['label' => 'Step numbers', 'default' => '#69d4ff', 'rules' => ['.steps li > span' => 'color']],
                'divider' => ['label' => 'Dividers', 'default' => null, 'rules' => ['.steps li, .steps li:first-child' => 'border-color']],
                'overlay' => ['label' => 'Shade over the picture', 'default' => '#050713', 'rules' => ['.process-visual::after' => ['background' => 'linear-gradient(0deg, {value}, color-mix(in srgb, {value} 30%, transparent))']]],
            ],
        ],

        /* Testimonials to footer ---------------------------------------------- */
        'testimonials' => [
            'label' => 'Testimonials',
            'group' => 'Testimonials to footer',
            'help' => 'Client photos and software screens stay as they are.',
            'colors' => [
                'glow' => ['label' => 'Background glow', 'default' => '#133451', 'rules' => ['.testimonials-home' => $radial('93% 15%', '58%', 'var(--navy)')]],
                'panel' => ['label' => 'Quote panel', 'default' => '#0c1928', 'rules' => ['.quote-track' => 'background']],
                'quote' => ['label' => 'Quote text', 'default' => '#f7f8fa', 'rules' => ['.story-caption blockquote' => 'color']],
                'tab' => ['label' => 'Selected story', 'default' => '#17334a', 'rules' => ['.story-choice[aria-pressed="true"], .story-choice:hover' => 'background']],
                'tab_border' => ['label' => 'Selected story border', 'default' => '#69d4ff', 'rules' => ['.story-choice[aria-pressed="true"], .story-choice:hover' => 'border-color']],
                'controls' => ['label' => 'Arrow button borders', 'default' => null, 'rules' => ['.quote-controls button' => 'border-color']],
            ],
            'art' => ['target' => '.testimonials-home', 'label' => 'Texture beside the panel', 'width' => 800, 'height' => 1200],
        ],
        'about' => [
            'label' => 'About ITQAN',
            'group' => 'Testimonials to footer',
            'colors' => [
                'background' => ['label' => 'Background', 'default' => '#f5f3ee', 'rules' => ['#about' => 'background']],
                'card' => ['label' => 'Mission and vision cards', 'default' => '#fbfaf7', 'rules' => ['.about-purpose article' => 'background']],
                'icon' => ['label' => 'Icons', 'default' => '#00658e', 'rules' => ['.about-purpose-icon' => 'color']],
                'icon_background' => ['label' => 'Icon background', 'default' => '#e5f3fa', 'rules' => ['.about-purpose-icon' => 'background']],
                'frame' => ['label' => 'Frame around the office photo', 'default' => null, 'rules' => ['.about-photo' => ['box-shadow' => '0 0 0 3px {value}']]],
            ],
            'images' => [
                'background' => ['label' => 'Background image', 'width' => 1920, 'height' => 1080, 'focus' => true, 'cover' => '#about', 'help' => 'Fills the whole section background, cropped to fit. Cards and text stay on top, so choose a calm picture.'],
            ],
        ],
        'journey' => [
            'label' => 'Our journey and ITQAN in numbers',
            'group' => 'Testimonials to footer',
            'colors' => [
                'panel' => ['label' => 'Timeline panel', 'default' => '#050713', 'rules' => ['.about-journey' => ['background' => 'radial-gradient(at left bottom, color-mix(in srgb, {value}, #ffffff 12%), transparent 65%), {value}']]],
                'milestone' => ['label' => 'Milestone dots and dates', 'default' => '#69d4ff', 'rules' => ['.about-journey-events li::before' => 'background', '.about-journey-date, .about-journey-controls button' => 'color']],
                'active' => ['label' => 'Selected milestone', 'default' => '#15344b', 'rules' => ['.about-journey-events li.active' => 'background']],
                'numbers' => ['label' => 'Numbers', 'default' => '#69d4ff', 'rules' => ['.about-metrics strong' => 'color']],
                'card' => ['label' => 'Number cards', 'default' => '#0b2034', 'rules' => ['.about-metrics article' => 'background']],
            ],
            'art' => ['target' => '.about-journey', 'label' => 'Faint pattern in the panel', 'width' => 600, 'height' => 600, 'mode' => 'pattern', 'size' => '240px'],
        ],
        'principles' => [
            'label' => 'What you can expect',
            'group' => 'Testimonials to footer',
            'colors' => [
                'icon' => ['label' => 'List icons', 'default' => '#005e8b', 'rules' => ['.about-principle-icon' => 'color']],
                'heading' => ['label' => 'Headings', 'default' => '#08111f', 'rules' => ['.about-principles h3, .about-principle-grid h4' => 'color']],
                'divider' => ['label' => 'Dividers', 'default' => '#d2d9df', 'rules' => ['.about-principle-grid, .about-principle-grid article' => 'border-color']],
            ],
        ],
        'contact' => [
            'label' => 'Contact and enquiry form',
            'group' => 'Testimonials to footer',
            'help' => 'The form stays on a solid colour, and error messages stay red. The Send button follows the primary button.',
            'colors' => [
                'glow' => ['label' => 'Background glow', 'default' => '#123354', 'rules' => ['.contact-section' => $radial('20% 100%', '60%', 'var(--ink)')]],
                'panel' => ['label' => 'Form panel', 'default' => '#fbfaf7', 'rules' => ['.contact-embed' => 'background']],
                'focus' => ['label' => 'Field focus border', 'default' => '#005e8b', 'rules' => ['#enquiry-form input:focus, #enquiry-form select:focus, #enquiry-form textarea:focus' => 'border-color']],
            ],
            'art' => ['target' => '.contact-section', 'label' => 'Image or effect on the start side', 'width' => 800, 'height' => 1200],
        ],
        'footer' => [
            'label' => 'Footer',
            'group' => 'Testimonials to footer',
            'colors' => [
                'background' => ['label' => 'Background', 'default' => '#060b15', 'rules' => ['.site-footer' => 'background']],
                'link' => ['label' => 'Links', 'default' => '#aeb6c5', 'rules' => ['.footer-column, .footer-bottom' => 'color']],
                'heading' => ['label' => 'Headings', 'default' => '#f7f8fa', 'rules' => ['.footer-column h3' => 'color']],
                'hover' => ['label' => 'Hover', 'default' => '#69d4ff', 'rules' => ['.footer-column a:hover, .footer-bottom a:hover' => 'color']],
                'border' => ['label' => 'Top border', 'default' => null, 'rules' => ['.site-footer' => ['box-shadow' => 'inset 0 1px 0 {value}'], '.footer-bottom' => 'border-top-color']],
            ],
            'art' => ['target' => '.site-footer', 'label' => 'Footer artwork', 'width' => 800, 'height' => 600],
        ],
    ],

    // Text and background pairs checked for readability when an event is saved.
    'contrast' => [
        ['button.text', 'button.fill', 'Primary button'],
        ['secondary.text', 'secondary.fill', 'Secondary button'],
        ['text_dark.text', 'surfaces.dark', 'Text on dark sections'],
        ['text_dark.muted', 'surfaces.dark', 'Muted text on dark sections'],
        ['text_dark.highlight', 'surfaces.dark', 'Highlights on dark sections'],
        ['text_light.text', 'surfaces.light', 'Text on light sections'],
        ['text_light.muted', 'surfaces.light', 'Muted text on light sections'],
        ['text_light.link', 'surfaces.light', 'Links on light sections'],
        ['header.link', 'header.background', 'Header links'],
        ['menu.link', 'menu.background', 'Section menu links'],
        ['strip.text', 'strip.background', 'Strip under the hero'],
        ['services.icon', 'services.icon_background', 'Service icons'],
        ['footer.link', 'footer.background', 'Footer links'],
    ],

    // Sample colours from the theme guide (Ramadan) and two more to start from.
    'presets' => [
        'ramadan' => [
            'name' => 'Ramadan',
            'description' => 'Deep green and warm gold, with a crescent moon and lanterns.',
            'message' => 'Ramadan Mubarak',
            'icon' => 'moon',
            'ambient' => 'stars',
            'colors' => [
                'bar' => ['background' => '#3a2b1b', 'text' => '#f3cb83', 'icon' => '#f3cb83'],
                'button' => ['fill' => '#f3cb83', 'text' => '#142521', 'hover' => '#ffe3ad'],
                'secondary' => ['fill' => '#143b35', 'text' => '#fff0d3', 'border' => '#c39958', 'hover' => '#205249'],
                'text_dark' => ['highlight' => '#f3cb83', 'accent' => '#c39958'],
                'text_light' => ['text' => '#08111f', 'muted' => '#475467', 'link' => '#0c5648'],
                'header' => ['background' => '#0c2927', 'hover' => '#f3cb83', 'icon' => '#f3cb83'],
                'menu' => ['background' => '#143b35', 'link' => '#f1e6cf', 'hover' => '#ffffff', 'underline' => '#c39958', 'icon' => '#f3cb83', 'border' => '#2b5a50'],
                'hero' => ['overlay' => '#071a18', 'highlight' => '#f3cb83', 'label' => '#f3cb83', 'icon' => '#f3cb83'],
                'strip' => ['background' => '#163e36', 'text' => '#f3e3c0', 'icon' => '#f3cb83'],
                'services' => ['icon_background' => '#f6ead2', 'icon' => '#0c5648'],
                'products' => ['glow' => '#123d35'],
                'work' => ['border' => '#d9c39a', 'category' => '#0c5648'],
                'capabilities' => ['glow' => '#123d35', 'active' => '#f3cb83'],
                'technology' => ['glow' => '#0f3b32', 'open' => '#f3cb83'],
                'process' => ['numbers' => '#f3cb83', 'overlay' => '#1d150c'],
                'testimonials' => ['glow' => '#102f2b', 'tab' => '#173c35', 'tab_border' => '#f3cb83'],
                'about' => ['frame' => '#c39958', 'icon' => '#0c5648', 'icon_background' => '#f6ead2'],
                'journey' => ['panel' => '#0c2927', 'milestone' => '#f3cb83', 'numbers' => '#f3cb83', 'active' => '#173c35', 'card' => '#102f2b'],
                'principles' => ['icon' => '#0c5648'],
                'contact' => ['glow' => '#123d35', 'focus' => '#0c5648'],
                'footer' => ['background' => '#0c2927', 'hover' => '#f3cb83', 'border' => '#c39958'],
            ],
            'settings' => [
                'hero' => ['strength' => 70],
                'services' => ['art_side' => 'start', 'art_strength' => 20],
                'contact' => ['art_side' => 'start'],
            ],
        ],
        'eid-ul-fitr' => [
            'name' => 'Eid-ul-Fitr',
            'description' => 'Bright teal and festive gold.',
            'message' => 'Eid Mubarak',
            'icon' => 'star',
            'ambient' => 'sparkles',
            'colors' => [
                'bar' => ['background' => '#0f4c45', 'text' => '#fff4d6', 'icon' => '#f6c453'],
                'button' => ['fill' => '#f6c453', 'text' => '#08332f', 'hover' => '#ffd97a'],
                'secondary' => ['fill' => '#0f4c45', 'text' => '#fff4d6', 'border' => '#f6c453', 'hover' => '#146157'],
                'text_dark' => ['highlight' => '#f6c453', 'accent' => '#f6c453'],
                'text_light' => ['link' => '#0b5c52'],
                'header' => ['background' => '#08332f', 'hover' => '#f6c453', 'icon' => '#f6c453'],
                'menu' => ['background' => '#0f4c45', 'link' => '#e6f4f1', 'hover' => '#ffffff', 'underline' => '#f6c453', 'icon' => '#f6c453'],
                'hero' => ['overlay' => '#06231f', 'highlight' => '#f6c453', 'label' => '#f6c453', 'icon' => '#f6c453'],
                'strip' => ['background' => '#f6c453', 'text' => '#08332f', 'icon' => '#08332f'],
                'capabilities' => ['active' => '#f6c453'],
                'process' => ['numbers' => '#f6c453'],
                'journey' => ['milestone' => '#f6c453', 'numbers' => '#f6c453'],
                'footer' => ['background' => '#08332f', 'hover' => '#f6c453', 'border' => '#f6c453'],
            ],
            'settings' => [
                'hero' => ['strength' => 65],
            ],
        ],
        'christmas' => [
            'name' => 'Christmas',
            'description' => 'Pine green, berry red and warm gold.',
            'message' => 'Merry Christmas and a happy new year',
            'icon' => 'tree',
            'ambient' => 'snow',
            'colors' => [
                'bar' => ['background' => '#7f1d1d', 'text' => '#fff7ed', 'icon' => '#fcd34d'],
                'button' => ['fill' => '#b91c1c', 'text' => '#ffffff', 'hover' => '#991b1b'],
                'secondary' => ['fill' => '#123524', 'text' => '#fff7ed', 'border' => '#fcd34d', 'hover' => '#1b4a33'],
                'text_dark' => ['highlight' => '#fcd34d', 'accent' => '#dc2626'],
                'text_light' => ['link' => '#14532d'],
                'header' => ['background' => '#0f2a1d', 'hover' => '#fcd34d', 'icon' => '#fcd34d'],
                'menu' => ['background' => '#123524', 'link' => '#ecfdf5', 'hover' => '#ffffff', 'underline' => '#dc2626', 'icon' => '#fcd34d'],
                'hero' => ['overlay' => '#06140d', 'highlight' => '#fcd34d', 'label' => '#fcd34d', 'icon' => '#fcd34d'],
                'strip' => ['background' => '#b91c1c', 'text' => '#fff7ed', 'icon' => '#fcd34d'],
                'capabilities' => ['active' => '#fcd34d'],
                'process' => ['numbers' => '#fcd34d'],
                'journey' => ['milestone' => '#fcd34d', 'numbers' => '#fcd34d'],
                'footer' => ['background' => '#0f2a1d', 'hover' => '#fcd34d', 'border' => '#b91c1c'],
            ],
            'settings' => [
                'hero' => ['strength' => 70],
            ],
        ],
        'new-year' => [
            'name' => 'New Year',
            'description' => 'Midnight navy with silver and gold, and falling gold sparkles.',
            'message' => 'Happy New Year',
            'icon' => 'sparkle',
            'ambient' => 'sparkles',
            'colors' => [
                'bar' => ['background' => '#0b1a33', 'text' => '#f5f7fb', 'icon' => '#f5c95c'],
                'button' => ['fill' => '#f5c95c', 'text' => '#0b1a33', 'hover' => '#ffd97a'],
                'secondary' => ['fill' => '#132a4f', 'text' => '#f5f7fb', 'border' => '#f5c95c', 'hover' => '#1d3b6b'],
                'text_dark' => ['highlight' => '#f5c95c', 'accent' => '#f5c95c'],
                'text_light' => ['link' => '#1e3a8a'],
                'header' => ['background' => '#0b1a33', 'hover' => '#f5c95c', 'icon' => '#f5c95c'],
                'menu' => ['background' => '#132a4f', 'link' => '#e8edf7', 'hover' => '#ffffff', 'underline' => '#f5c95c', 'icon' => '#f5c95c'],
                'hero' => ['overlay' => '#050c1a', 'highlight' => '#f5c95c', 'label' => '#f5c95c', 'icon' => '#f5c95c'],
                'strip' => ['background' => '#f5c95c', 'text' => '#0b1a33', 'icon' => '#0b1a33'],
                'capabilities' => ['active' => '#f5c95c'],
                'process' => ['numbers' => '#f5c95c'],
                'journey' => ['milestone' => '#f5c95c', 'numbers' => '#f5c95c'],
                'footer' => ['background' => '#0b1a33', 'hover' => '#f5c95c', 'border' => '#f5c95c'],
            ],
            'settings' => [
                'hero' => ['strength' => 70],
            ],
        ],
    ],
];
