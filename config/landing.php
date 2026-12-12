<?php

/*
|--------------------------------------------------------------------------
| New home page (landing) sections
|--------------------------------------------------------------------------
|
| Every section of the redesigned home page is a row in `home_sections`
| (section_key starts with "landing_") and its repeatable parts are rows in
| `home_section_items`. This file only describes which fields the admin
| shows for each section and item type. The content itself lives in the
| database and is seeded by Database\Seeders\LandingPageSeeder.
|
| Field keys:
|   label, title, lead, description, button_text, button_url,
|   badge, subtitle, text, button_class   -> real table columns
|   settings.<name>                         -> stored in the JSON "settings" column
|   image (items only)                      -> uploaded file, saved in settings.image_path
|
| Images: each image shows what was uploaded in /admin, else the picture that
| ships with the site, else the placeholder (public/images/placeholder.webp):
|   - section image fields name their shipped picture here ('default'), used
|     until the section is first saved,
|   - items keep theirs in settings.default_image_path,
|   - Insights stories keep theirs in the default_image_path column.
| "Remove" in /admin clears both, so the placeholder shows. 'placeholder' =>
| false marks an optional image that shows nothing instead; 'size' is the
| size hint shown next to the upload box.
|
| Field types: text, textarea, html (allows <br> <em> <strong> <span>),
| lines (one entry per line, shown as a list), pairs ("Heading | text" per
| line), url, image, select.
|
| Translation: every text, textarea, html, lines and pairs field is translated
| into Bangla and Chinese (config/translation.php). 'translate' => false keeps
| a field English only, for example phone numbers.
|
*/

$buttonStyles = ['blue' => 'Blue', 'light' => 'White', 'outline' => 'Outline'];

return [
    'prefix' => 'landing_',

    // Bump this after changing public/assets/css/site/*.css or public/assets/js/site.js
    // so browsers load the new files instead of an old cached copy.
    'asset_version' => '2026-12-16-event-themes-1',

    'sections' => [
        'landing_hero' => [
            'admin_title' => 'Hero (top banner)',
            'anchor' => 'top',
            'fields' => [
                'label' => ['label' => 'Small label above the headline', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html', 'help' => 'Use <br> for a new line and <em>word</em> for the blue word.'],
                'lead' => ['label' => 'Text under the headline', 'type' => 'textarea'],
                'settings.image' => ['label' => 'Background photo (also shown while the video loads)', 'type' => 'image'],
                'settings.video' => ['label' => 'Background video link (MP4, optional)', 'type' => 'url', 'help' => 'For example /images/landing/itqan-banner.mp4. It always plays muted. Leave empty to show only the photo.'],
                'settings.note_label' => ['label' => 'Corner card small label', 'type' => 'text'],
                'settings.note_title' => ['label' => 'Corner card text', 'type' => 'text'],
                'settings.note_url' => ['label' => 'Corner card link', 'type' => 'url'],
            ],
            'items' => [
                'button' => [
                    'label' => 'Button',
                    'fields' => [
                        'button_text' => ['label' => 'Button text', 'type' => 'text'],
                        'button_url' => ['label' => 'Button link', 'type' => 'url'],
                        'button_class' => ['label' => 'Button style', 'type' => 'select', 'options' => $buttonStyles],
                        'badge' => ['label' => 'Icon after the text', 'type' => 'icon', 'help' => 'Pick an icon name from the list as you type (line icons from lucide.dev). Anything else is shown as typed.'],
                    ],
                ],
                'ticker' => [
                    'label' => 'Moving strip word',
                    'fields' => [
                        'title' => ['label' => 'Text', 'type' => 'text'],
                    ],
                ],
            ],
        ],

        'landing_services' => [
            'admin_title' => 'Our services',
            'anchor' => 'services',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Intro text', 'type' => 'textarea'],
            ],
            'items' => [
                'service' => [
                    'label' => 'Service card',
                    'fields' => [
                        'badge' => ['label' => 'Icon', 'type' => 'icon', 'help' => 'Pick an icon name from the list as you type (line icons from lucide.dev). Anything else is shown as typed.'],
                        'title' => ['label' => 'Service name', 'type' => 'text'],
                        'text' => ['label' => 'Short description', 'type' => 'textarea'],
                        'settings.details_title' => ['label' => 'Fold-out title', 'type' => 'text'],
                        'settings.details_text' => ['label' => 'Fold-out text', 'type' => 'textarea'],
                        'settings.details_points' => ['label' => 'Fold-out list (one per line)', 'type' => 'lines'],
                        'image' => ['label' => 'Card photo (optional, makes it a dark photo card)', 'type' => 'image', 'placeholder' => false],
                    ],
                ],
            ],
        ],

        'landing_products' => [
            'admin_title' => 'Our products',
            'anchor' => 'products',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
            ],
            'items' => [
                'product' => [
                    'label' => 'Product',
                    'fields' => [
                        'badge' => ['label' => 'Category line', 'type' => 'text'],
                        'title' => ['label' => 'Product name', 'type' => 'text'],
                        'settings.site_url' => ['label' => 'Product website', 'type' => 'url'],
                        'text' => ['label' => 'Description', 'type' => 'textarea'],
                        'image' => ['label' => 'Screenshot', 'type' => 'image'],
                        'settings.details_title' => ['label' => 'Fold-out title', 'type' => 'text'],
                        'settings.features' => ['label' => 'Feature chips (one per line)', 'type' => 'lines'],
                        'settings.details_blocks' => ['label' => 'Fold-out blocks: "Heading | text", one per line', 'type' => 'pairs'],
                        'button_text' => ['label' => 'Link text', 'type' => 'text'],
                        'button_url' => ['label' => 'Link', 'type' => 'url'],
                    ],
                ],
            ],
        ],

        'landing_clarity' => [
            'admin_title' => 'Clarity check (where does work get stuck?)',
            'anchor' => 'clarity',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Intro text', 'type' => 'textarea'],
                'settings.response_label' => ['label' => 'Answer card small label', 'type' => 'text'],
            ],
            'items' => [
                'situation' => [
                    'label' => 'Situation',
                    'fields' => [
                        'title' => ['label' => 'Situation (button text)', 'type' => 'text'],
                        'subtitle' => ['label' => 'Answer headline', 'type' => 'text'],
                        'text' => ['label' => 'Answer text', 'type' => 'textarea'],
                        'settings.tags' => ['label' => 'Tags (one per line)', 'type' => 'lines'],
                        'button_text' => ['label' => 'Link text', 'type' => 'text'],
                        'button_url' => ['label' => 'Link', 'type' => 'url'],
                    ],
                ],
            ],
        ],

        'landing_work' => [
            'admin_title' => 'Selected work (portfolio)',
            'anchor' => 'work',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
            ],
            'items' => [
                'project' => [
                    'label' => 'Project',
                    'fields' => [
                        'badge' => ['label' => 'Category', 'type' => 'text'],
                        'title' => ['label' => 'Project name', 'type' => 'text'],
                        'text' => ['label' => 'Short description', 'type' => 'textarea'],
                        'image' => ['label' => 'Screenshot (shown inside a laptop)', 'type' => 'image', 'size' => '1600 × 1000 px · ratio 16:10'],
                        'settings.details_title' => ['label' => 'Fold-out title', 'type' => 'text'],
                        'settings.steps' => ['label' => 'Workflow chips (optional, one per line)', 'type' => 'lines'],
                        'settings.details_blocks' => ['label' => 'Fold-out blocks: "Heading | text", one per line', 'type' => 'pairs'],
                        'button_text' => ['label' => 'Link inside the fold-out (optional)', 'type' => 'text'],
                        'button_url' => ['label' => 'Link', 'type' => 'url'],
                    ],
                ],
            ],
        ],

        'landing_capabilities' => [
            'admin_title' => 'Featured capabilities',
            'anchor' => 'capabilities',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Intro text', 'type' => 'textarea'],
                'settings.all_label' => ['label' => 'Filter button for everything', 'type' => 'text'],
            ],
            'items' => [
                'capability' => [
                    'label' => 'Capability',
                    'fields' => [
                        'badge' => ['label' => 'Project name (also used as the filter)', 'type' => 'text'],
                        'subtitle' => ['label' => 'Area (optional)', 'type' => 'text'],
                        'title' => ['label' => 'Capability name', 'type' => 'text'],
                        'text' => ['label' => 'Description', 'type' => 'textarea'],
                        'image' => ['label' => 'Image', 'type' => 'image', 'size' => '1600 × 1000 px · ratio 16:10'],
                    ],
                ],
            ],
        ],

        'landing_technology' => [
            'admin_title' => 'Technology and AI',
            'anchor' => 'technology',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Intro text', 'type' => 'textarea'],
                'settings.platforms_title' => ['label' => 'Platforms box title', 'type' => 'text'],
                'settings.ai_title' => ['label' => 'AI box title', 'type' => 'text'],
            ],
            'items' => [
                'logo' => [
                    'label' => 'Technology logo',
                    'fields' => [
                        'title' => ['label' => 'Technology name', 'type' => 'text', 'translate' => false],
                        'image' => ['label' => 'Logo', 'type' => 'image', 'placeholder' => false, 'size' => '256 × 256 px · ratio 1:1 (square PNG)'],
                    ],
                ],
                'platform' => [
                    'label' => 'Platform tile',
                    'fields' => [
                        'badge' => ['label' => 'Icon', 'type' => 'icon', 'help' => 'Pick an icon name from the list as you type (line icons from lucide.dev). Anything else is shown as typed.'],
                        'title' => ['label' => 'Name', 'type' => 'text'],
                        'text' => ['label' => 'Short line', 'type' => 'text'],
                    ],
                ],
                'ai_use' => [
                    'label' => 'AI use',
                    'fields' => [
                        'title' => ['label' => 'Team / area', 'type' => 'text'],
                        'text' => ['label' => 'How AI helps', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],

        'landing_process' => [
            'admin_title' => 'How we work',
            'anchor' => 'approach',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'settings.image' => ['label' => 'Photo behind the headline', 'type' => 'image'],
            ],
            'items' => [
                'step' => [
                    'label' => 'Step',
                    'fields' => [
                        'badge' => ['label' => 'Number', 'type' => 'text'],
                        'title' => ['label' => 'Step name', 'type' => 'text'],
                        'text' => ['label' => 'Description', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],

        'landing_testimonials' => [
            'admin_title' => 'Testimonials',
            'anchor' => 'testimonials',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
            ],
            'items' => [
                'testimonial' => [
                    'label' => 'Testimonial',
                    'fields' => [
                        'badge' => ['label' => 'Project type (small label)', 'type' => 'text'],
                        'text' => ['label' => 'Quote', 'type' => 'textarea'],
                        'title' => ['label' => 'Person name', 'type' => 'text'],
                        'subtitle' => ['label' => 'Role and company', 'type' => 'text'],
                        'settings.short_label' => ['label' => 'Short label in the side list', 'type' => 'text'],
                        'image' => ['label' => 'Photo', 'type' => 'image', 'size' => '1600 × 1000 px · ratio 16:10'],
                        'settings.image_note' => ['label' => 'Photo note', 'type' => 'text'],
                    ],
                ],
            ],
        ],

        'landing_about' => [
            'admin_title' => 'About ITQAN and numbers',
            'anchor' => 'about',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Text under the headline', 'type' => 'textarea'],
                'settings.image' => ['label' => 'Photo (shown next to the headline)', 'type' => 'image'],
                'settings.image_caption' => ['label' => 'Text over the bottom of the photo', 'type' => 'text'],
                'button_text' => ['label' => 'Download button text (leave empty to hide the button)', 'type' => 'text'],
                'button_url' => ['label' => 'Download link (leave empty to show it as not ready)', 'type' => 'url'],
                'settings.button_note' => ['label' => 'Note next to the download button', 'type' => 'text'],
                'settings.story_title' => ['label' => 'Story title', 'type' => 'text'],
                'settings.story_text' => ['label' => 'Story text', 'type' => 'lines', 'help' => 'One paragraph per line.'],
                'settings.mission_title' => ['label' => 'Mission title', 'type' => 'text'],
                'settings.mission_text' => ['label' => 'Mission text', 'type' => 'textarea'],
                'settings.vision_title' => ['label' => 'Vision title', 'type' => 'text'],
                'settings.vision_text' => ['label' => 'Vision text', 'type' => 'textarea'],
                'settings.journey_title' => ['label' => 'Journey title', 'type' => 'text'],
                'settings.journey_help' => ['label' => 'Journey help text', 'type' => 'text'],
                'settings.stats_title' => ['label' => 'Numbers title', 'type' => 'text'],
                'settings.principles_title' => ['label' => 'Promises title', 'type' => 'text'],
            ],
            'items' => [
                'milestone' => [
                    'label' => 'Journey milestone',
                    'fields' => [
                        'subtitle' => ['label' => 'Date (for example November 2026)', 'type' => 'text'],
                        'title' => ['label' => 'What happened', 'type' => 'text'],
                        'text' => ['label' => 'Small note (optional)', 'type' => 'textarea'],
                    ],
                ],
                'stat' => [
                    'label' => 'Number',
                    'fields' => [
                        'title' => ['label' => 'Number (for example 267+)', 'type' => 'text'],
                        'text' => ['label' => 'What it counts', 'type' => 'text'],
                        'subtitle' => ['label' => 'Small note (optional)', 'type' => 'text'],
                    ],
                ],
                'principle' => [
                    'label' => 'Promise',
                    'fields' => [
                        'badge' => ['label' => 'Icon', 'type' => 'icon', 'help' => 'Pick an icon name from the list as you type (line icons from lucide.dev). Anything else is shown as typed.'],
                        'title' => ['label' => 'Title', 'type' => 'text'],
                        'text' => ['label' => 'Text', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],

        'landing_founder' => [
            'admin_title' => 'Founder',
            'anchor' => 'founder',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Founder name', 'type' => 'html'],
                'description' => ['label' => 'Short bio', 'type' => 'textarea'],
                'button_text' => ['label' => 'Download button text', 'type' => 'text'],
                'button_url' => ['label' => 'Download link (leave empty to show it as not ready)', 'type' => 'url'],
                'settings.button_note' => ['label' => 'Note next to the download button', 'type' => 'text'],
                'settings.profile_url' => ['label' => 'Profile link on the name (optional)', 'type' => 'url'],
                'settings.linkedin_url' => ['label' => 'Founder LinkedIn link (optional)', 'type' => 'url'],
                'settings.image' => ['label' => 'Photo next to the bio', 'type' => 'image'],
                'settings.stats_title' => ['label' => 'Heading above the numbers', 'type' => 'text'],
            ],
            'items' => [
                'stat' => [
                    'label' => 'Number',
                    'fields' => [
                        'badge' => ['label' => 'Icon', 'type' => 'icon', 'help' => 'Pick an icon name from the list as you type (line icons from lucide.dev). Anything else is shown as typed.'],
                        'title' => ['label' => 'Number', 'type' => 'text'],
                        'text' => ['label' => 'What it counts', 'type' => 'text'],
                    ],
                ],
            ],
        ],

        'landing_faq' => [
            'admin_title' => 'Questions (FAQ)',
            'anchor' => 'faq',
            'fields' => [
                'title' => ['label' => 'Title', 'type' => 'html'],
            ],
            'items' => [
                'faq' => [
                    'label' => 'Question',
                    'fields' => [
                        'title' => ['label' => 'Question', 'type' => 'text'],
                        'text' => ['label' => 'Answer', 'type' => 'textarea'],
                    ],
                ],
            ],
        ],

        // Shows the newest published stories from Admin > Insights. Hidden on the page when there are none.
        'landing_insights' => [
            'admin_title' => 'Latest insights',
            'anchor' => 'insights',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Intro text', 'type' => 'textarea'],
                'button_text' => ['label' => 'Button text', 'type' => 'text'],
                'button_url' => ['label' => 'Button link', 'type' => 'url'],
                'settings.count' => ['label' => 'How many stories to show', 'type' => 'select', 'options' => ['3' => '3 stories', '6' => '6 stories']],
            ],
            'items' => [],
        ],

        'landing_contact' => [
            'admin_title' => 'Contact and enquiry form',
            'anchor' => 'contact',
            'fields' => [
                'label' => ['label' => 'Small label', 'type' => 'text'],
                'title' => ['label' => 'Headline', 'type' => 'html'],
                'lead' => ['label' => 'Text', 'type' => 'textarea'],
                'settings.location' => ['label' => 'Location', 'type' => 'text'],
                'settings.phones' => ['label' => 'WhatsApp numbers: "Link text | number", one per line', 'type' => 'pairs', 'translate' => false, 'help' => 'Each one shows as a link that opens a WhatsApp chat. Include the country code, for example: WhatsApp | +880 1742 110660'],
                'settings.linkedin_text' => ['label' => 'LinkedIn link text', 'type' => 'text'],
                'settings.linkedin_url' => ['label' => 'LinkedIn link', 'type' => 'url'],
                'settings.facebook_text' => ['label' => 'Facebook link text', 'type' => 'text'],
                'settings.facebook_url' => ['label' => 'Facebook link', 'type' => 'url'],
                'settings.form_title' => ['label' => 'Form title', 'type' => 'text'],
                'settings.topics' => ['label' => 'Topic choices (one per line)', 'type' => 'lines'],
                'button_text' => ['label' => 'Send button text', 'type' => 'text'],
            ],
            'items' => [],
        ],
    ],
];
