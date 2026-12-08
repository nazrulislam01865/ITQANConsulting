<?php

/*
|--------------------------------------------------------------------------
| Fixed wording of the public pages
|--------------------------------------------------------------------------
|
| Words written into the page templates rather than edited in the admin:
| form labels, buttons, messages and screen-reader labels. They are
| translated like everything else (Admin > Translations, group "Page
| wording") and shown with @ui('group.key') in the templates.
|
| Change the English here; the new text is translated within about five
| minutes (or run php artisan translation:backfill). Removing an entry stops
| its translation; the history is kept.
|
| Each entry: 'key' => ['English text', 'Where it is shown (for the translator and the admin list)'].
|
*/

return [
    'general' => [
        'skip_to_content' => ['Skip to content', 'Link for keyboard users at the very top of the page'],
        'back_to_top' => ['Back to top', 'Link at the bottom of the page'],
        'menu' => ['Menu', 'Button that opens the menu on phones'],
        'previous' => ['Previous', 'Screen-reader label of a left arrow button that scrolls cards'],
        'next' => ['Next', 'Screen-reader label of a right arrow button that scrolls cards'],
        'page_title' => ['Make work clearer', 'Browser tab title after the company name'],
    ],

    'header' => [
        'language' => ['Language', 'Screen-reader label of the language menu button'],
        'coming_soon' => ['Coming soon', 'Next to a language in the language menu that is not ready yet'],
        'sections' => ['Sections', 'Screen-reader label of the row of section links'],
        'hear_name' => ['Hear how to say ITQAN', 'Button next to the logo that plays how to pronounce the name'],
        'stop_name' => ['Stop pronunciation', 'The same button while the sound plays'],
        'audio_failed' => ['Audio could not play. ITQAN is pronounced it-kahn.', 'Message when the pronunciation sound cannot play'],
    ],

    'cards' => [
        'whats_included' => ['What’s included', 'Default button on a service card that opens its details'],
        'explore_features' => ['Explore the features', 'Default button on a product card that opens its details'],
        'read_case_study' => ['Read the case study', 'Default button on a project card that opens its details'],
    ],

    'about' => [
        'timeline' => ['Timeline navigation', 'Screen-reader label of the timeline buttons'],
        'previous_milestone' => ['Previous milestone', 'Button that moves the timeline back'],
        'next_milestone' => ['Next milestone', 'Button that moves the timeline forward'],
        'timeline_position' => ['Timeline position', 'Screen-reader label of the "1 / 6" counter'],
        'milestones' => ['Company milestones', 'Screen-reader label of the timeline'],
    ],

    'capabilities' => [
        'filter' => ['Filter by project', 'Screen-reader label of the filter buttons'],
        'all' => ['All', 'Filter button that shows every item'],
    ],

    'technology' => [
        'logos' => ['Technologies we use', 'Screen-reader label of the wall of technology logos'],
    ],

    'testimonials' => [
        'region' => ['Testimonials', 'Screen-reader label of the testimonials slider'],
        'previous' => ['Previous testimonial', 'Left arrow button of the testimonials'],
        'next' => ['Next testimonial', 'Right arrow button of the testimonials'],
    ],

    'insights' => [
        'title' => ['Insights', 'Heading and browser tab title of the Insights page'],
        'lead' => ['Practical articles and lessons from our work in software delivery, AI, and business operations.', 'Introduction under the Insights page heading'],
        'featured' => ['FEATURED STORY', 'Small label above the featured story'],
        'read_story' => ['Read the story', 'Button that opens the featured story'],
        'browse' => ['Browse stories', 'Heading above the list of stories'],
        'empty' => ['No stories yet. Please check back soon.', 'Shown when there are no stories'],
        'filter' => ['Filter by category', 'Screen-reader label of the category buttons'],
        'all' => ['All', 'Category button that shows every story'],
        'news' => ['News', 'Story category'],
        'trends' => ['Trends', 'Story category'],
        'articles' => ['Articles', 'Story category'],
        'search' => ['Search stories', 'Label of the search box'],
        'search_hint' => ['Type a word', 'Hint inside the search box'],
        'story' => ['story', 'After a number: 1 story'],
        'stories' => ['stories', 'After a number: 5 stories'],
        'all_stories' => ['All stories', 'Link back to the list of stories'],
        'more' => ['Browse more stories', 'Button at the end of a story'],
        'min_read' => ['min read', 'After a number of minutes: 5 min read'],
    ],

    'contact' => [
        'form_title' => ['Send an enquiry', 'Default heading above the enquiry form'],
        'name' => ['Your name', 'Enquiry form field label'],
        'email' => ['Work email', 'Enquiry form field label'],
        'phone' => ['Mobile number', 'Enquiry form field label'],
        'company' => ['Company', 'Enquiry form field label'],
        'topic' => ['Topic', 'Enquiry form field label of a drop-down list'],
        'choose_topic' => ['Select a topic', 'First, empty choice of the topic drop-down list'],
        'message' => ['What would you like to improve?', 'Enquiry form label of the large message box'],
        'required' => ['Required', 'Screen-reader text for a field that must be filled in'],
        'send' => ['Send enquiry', 'Default button that sends the enquiry form'],
        'whatsapp_opens' => ['Opens a WhatsApp chat in a new tab', 'Screen-reader note on the WhatsApp link'],
        'thanks' => ['Thank you. Your message has been received. ITQAN will contact you soon.', 'Message shown after the enquiry form is sent'],
        'error_name' => ['Please enter your name.', 'Error shown under the form'],
        'error_email' => ['Please enter a valid email address.', 'Error shown under the form'],
        'error_message' => ['Please tell us what you would like to improve.', 'Error shown under the form'],
        'error_too_long' => ['Some of your answers are too long. Please shorten them.', 'Error shown under the form'],
        'error_captcha' => ['Please complete the CAPTCHA check and try again.', 'Error shown under the form'],
        'error_other' => ['Please check the form and try again.', 'Error shown under the form'],
    ],
];
