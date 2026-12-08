<?php

namespace Database\Seeders;

use App\Models\FooterMenuItem;
use App\Models\HomeSection;
use App\Models\NavigationMenuItem;
use Illuminate\Database\Seeder;

/**
 * Seeds the redesigned home page (sections "landing_*") with the
 * prototype content. Safe to run more than once: a section that already
 * exists is left untouched, so edits made in /admin are never overwritten.
 */
class LandingPageSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;

        foreach ($this->sections() as $key => $section) {
            $order += 10;

            $existing = HomeSection::query()->where('section_key', $key)->first();

            if ($existing) {
                $this->fillBlanks($existing, $section);
                continue;
            }

            $items = $section['items'] ?? [];
            unset($section['items']);

            $model = HomeSection::query()->create(array_merge([
                'section_key' => $key,
                'admin_title' => config("landing.sections.{$key}.admin_title", $key),
                'sort_order' => 1000 + $order,
                'is_active' => true,
            ], $section));

            foreach ($items as $index => $item) {
                $model->items()->create(array_merge([
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ], $item));
            }
        }

        $this->seedHeaderMenu();
        $this->seedFooterMenu();
    }

    /**
     * For a section that already exists, only fill settings that are still
     * empty (for example an item's default_image_path). Text edited in /admin
     * is never changed. Uploads (settings.image, settings.image_path) are never
     * seeded: section image defaults live in config/landing.php and item
     * defaults in settings.default_image_path, so a cleared upload simply
     * shows its default again.
     *
     * @param array<string,mixed> $section
     */
    private function fillBlanks(HomeSection $existing, array $section): void
    {
        $existing->settings = $this->mergeBlankSettings($existing->settings ?: [], $section['settings'] ?? []);

        // An earlier version seeded a wrong company LinkedIn address.
        if (($existing->settings['linkedin_url'] ?? null) === 'https://www.linkedin.com/company/itqan-consulting/') {
            $existing->settings = array_merge($existing->settings, ['linkedin_url' => $section['settings']['linkedin_url'] ?? null]);
        }

        $existing->save();

        foreach ($section['items'] ?? [] as $item) {
            if (empty($item['settings'])) {
                continue;
            }

            $match = $existing->items()
                ->where('item_type', $item['item_type'])
                ->where('title', $item['title'] ?? null)
                ->first();

            if ($match) {
                // First version used "Read the case study" as a plain link; it is now the fold-out title.
                if ($match->item_type === 'project' && $match->button_text === 'Read the case study') {
                    $match->button_text = $item['button_text'] ?? null;
                    $match->button_url = $item['button_url'] ?? null;
                }

                $match->settings = $this->mergeBlankSettings($match->settings ?: [], $item['settings']);
                $match->save();
            }
        }
    }

    /**
     * @param array<string,mixed> $current
     * @param array<string,mixed> $defaults
     * @return array<string,mixed>
     */
    private function mergeBlankSettings(array $current, array $defaults): array
    {
        foreach ($defaults as $key => $value) {
            if (! isset($current[$key]) || $current[$key] === '' || $current[$key] === null) {
                $current[$key] = $value;
            }
        }

        return $current;
    }

    /**
     * The new design uses one long page, so the header links jump to sections.
     * Old menu links are switched off (not deleted) and can be switched back on in /admin.
     */
    private function seedHeaderMenu(): void
    {
        if (NavigationMenuItem::query()->where('url', '/#services')->exists()) {
            return;
        }

        NavigationMenuItem::query()->update(['is_active' => false]);

        $links = [
            'Services' => '/#services',
            'Products' => '/#products',
            'Our work' => '/#work',
            'Technology & AI' => '/#technology',
            'Testimonials' => '/#testimonials',
            'About' => '/#about',
            'Insights' => '/insights',
            'Contact' => '/#contact',
        ];

        $sort = 0;
        foreach ($links as $label => $url) {
            $sort += 10;
            NavigationMenuItem::query()->create([
                'label' => $label,
                'route_name' => null,
                'url' => $url,
                'sort_order' => $sort,
                'is_active' => true,
            ]);
        }
    }

    private function seedFooterMenu(): void
    {
        if (FooterMenuItem::query()->where('group_key', 'company')->exists()) {
            return;
        }

        FooterMenuItem::query()->update(['is_active' => false]);

        $groups = [
            'company' => ['Company', [
                'About ITQAN' => '/#about',
                'How we work' => '/#approach',
                'Testimonials' => '/#testimonials',
            ]],
            'services' => ['Services', [
                'Business clarity' => '/#services',
                'ERP & automation' => '/#services',
                'Software & web development' => '/#services',
            ]],
            'explore' => ['Explore', [
                'Selected work' => '/#work',
                'Featured capabilities' => '/#capabilities',
                'Insights' => '/insights',
                'pmwaypoint.com' => 'https://pmwaypoint.com/',
                'Technology & AI' => '/#technology',
            ]],
            'contact' => ['Get in touch', [
                'Send an enquiry' => '/#contact',
            ]],
        ];

        foreach ($groups as $groupKey => [$groupTitle, $links]) {
            $sort = 0;
            foreach ($links as $label => $url) {
                $sort += 10;
                FooterMenuItem::query()->create([
                    'group_key' => $groupKey,
                    'group_title' => $groupTitle,
                    'label' => $label,
                    'route_name' => null,
                    'url' => $url,
                    'sort_order' => $sort,
                    'is_active' => true,
                ]);
            }
        }
    }

    /** @return array<string,array<string,mixed>> */
    private function sections(): array
    {
        return [
            'landing_hero' => [
                'label' => 'CONSULTING · TECHNOLOGY · DELIVERY',
                'title' => 'When business<br>feels messy,<br>we help make it <em>clear.</em>',
                'lead' => 'Get the right people, processes, and systems working together.',
                'settings' => [
                    'video' => '/images/landing/itqan-banner.mp4',
                    'note_label' => 'THE FIRST STEP',
                    'note_title' => 'Find where work gets stuck',
                    'note_url' => '#clarity',
                ],
                'items' => [
                    ['item_type' => 'button', 'button_text' => 'Start a conversation', 'button_url' => '#contact', 'button_class' => 'blue', 'badge' => 'arrow-up-right'],
                    ['item_type' => 'button', 'button_text' => 'See our work', 'button_url' => '#work', 'button_class' => 'outline', 'badge' => 'arrow-down'],
                    ['item_type' => 'ticker', 'title' => 'Business clarity'],
                    ['item_type' => 'ticker', 'title' => 'Project delivery'],
                    ['item_type' => 'ticker', 'title' => 'Custom software'],
                    ['item_type' => 'ticker', 'title' => 'ERP & automation'],
                    ['item_type' => 'ticker', 'title' => 'Team support'],
                ],
            ],

            'landing_services' => [
                'label' => 'OUR SERVICES',
                'title' => 'Good work needs<br>a clear way forward.',
                'lead' => 'From sorting out a process to building software or supporting a delivery team, start with the work that needs attention.',
                'items' => [
                    $this->service('compass', 'Consulting & Business Clarity', 'Map how work happens and leave with clear roles, requirements, and a plan.', 'We interview the people who do the work, trace decisions and handoffs, and agree which problems need attention first.', "Current and proposed workflow maps\nRequirements and decision notes\nSOPs and responsibility matrix\nA prioritized improvement plan", 'images/landing/office.jpg'),
                    $this->service('square-kanban', 'Project & Product Support', 'Bring priorities, risks, and decisions into view so your team can deliver with fewer surprises.', 'We assess delivery health and help the team set priorities, manage dependencies, and make decisions on schedule.', "Roadmap and backlog\nDelivery plan and status reporting\nRisk and dependency review\nProject audit or recovery plan"),
                    $this->service('code-xml', 'Software & Web Development', 'Design and build websites, portals, and custom tools around the people who use them.', 'We map user journeys, agree on essential features, prototype key screens, and build and test the solution.', "Website, web application, or portal\nUX flows and interface designs\nTest and launch plan\nDocumentation and handover"),
                    $this->service('workflow', 'ERP & Automation', 'Connect records, approvals, and reports so teams spend less time chasing updates.', 'We map how data moves between teams, define requirements for controls and reporting, and plan a rollout that fits the business.', "ERP scope and module map\nAutomation and approval workflows\nReporting requirements\nRollout and adoption support"),
                    $this->service('graduation-cap', 'Training & Coaching', 'Build skills in project management, business analysis, and everyday delivery through practical exercises.', 'We assess current skills, tailor sessions around everyday examples, and give learners exercises they can take back to work.', "Tailored workshops and coaching\nExercises and templates\nTeam learning plan\nFollow-up guidance"),
                    $this->service('users', 'Dedicated Team Support', 'Add project, design, development, or QA support when your team needs more capacity.', 'We define roles, ownership, working hours, and reporting before onboarding people into your existing delivery process.', "Role and onboarding plan\nProject, analysis, design, development, or QA support\nRegular progress reporting\nHandover and continuity plan"),
                ],
            ],

            'landing_products' => [
                'label' => 'OUR PRODUCTS',
                'title' => 'Learning built around real work.',
                'items' => [
                    [
                        'item_type' => 'product',
                        'badge' => 'Career development · In development',
                        'title' => 'pmwaypoint.com',
                        'text' => 'A learning and practice space for project managers, business analysts, scrum masters, and product managers.',
                        'button_text' => 'Register interest ↗',
                        'button_url' => '#contact',
                        'settings' => [
                            'default_image_path' => 'images/landing/product-pmwaypoint.webp',
                            'site_url' => 'https://pmwaypoint.com/',
                            'details_title' => 'Explore the features',
                            'features' => "Courses\nDaily challenges\nExam practice\nInterview practice\nCommunity",
                            'details_blocks' => "Learn in practical steps | Explore role-based courses, lesson exercises, and daily challenges.\nPractice for exams and interviews | Prepare with a planned PMP exam simulator and AI-assisted interview practice, with feedback on answers and areas to improve.\nLearn with others | Discuss real work scenarios and build a profile that reflects your skills and progress.",
                        ],
                    ],
                ],
            ],

            'landing_clarity' => [
                'label' => 'CLARITY CHECK',
                'title' => 'Where does work<br>get stuck?',
                'lead' => 'Pick a situation that feels familiar to see where we’d begin.',
                'settings' => ['response_label' => 'WHERE WE’D BEGIN'],
                'items' => [
                    $this->situation('Our process is undocumented', 'Make the workflow visible.', 'Walk through one job with the people doing it. Map the handoffs, decisions, and approvals so everyone can see what happens next.', "Process interviews\nWorkflow map\nClear ownership"),
                    $this->situation('Projects keep slipping', 'Find what keeps shifting the date.', 'Review recent delays, open decisions, and dependencies. Agree on which items need action and give each one an owner.', "Delivery review\nDependencies\nAction plan"),
                    $this->situation('Reporting takes too long', 'Start with the decisions the report supports.', 'List what managers need to decide each week, where the numbers come from, and who verifies them. Then simplify the reporting routine.', "Reporting needs\nData sources\nReporting routine"),
                    $this->situation('Too much work is manual', 'Pick one repeatable task.', 'Trace a task your team does often. Identify where a rule, reminder, or integration can save time without disrupting checks and approvals.', "Workflow review\nAutomation options\nPilot"),
                    $this->situation('Our software doesn’t fit', 'Watch how people use the software.', 'Follow a real task from start to finish. Identify where users rely on spreadsheets or workarounds, then decide whether configuration, training, or a software change would help.', "User interviews\nWorkflow gaps\nPriorities"),
                    $this->situation('We’re unsure what system we need', 'Define what the system must support.', 'Agree on the users, workflows, and decisions the system should support. Use that brief to compare tools and estimate the effort involved.', "Requirements\nOptions review\nScope"),
                ],
            ],

            'landing_work' => [
                'label' => 'SELECTED WORK',
                'title' => 'A few problems<br>we helped solve.',
                'items' => [
                    $this->project('FLEET OPERATIONS', 'Fleetman PLUS', 'Fleet records and follow-up needed a clearer daily routine.', 'images/landing/portfolio-fleetman.webp', "ITQAN’s contribution | ITQAN studied the fleet operation, documented requirements, organized the modules, and guided the development team through delivery.\nThe result | Vehicles, drivers, trips, fuel, and document alerts can be managed from one place. The client reported less manual follow-up and better daily control."),
                    $this->project('BUSINESS OPERATIONS · WHITE-LABEL PROJECT', 'Inquiry & Order Management System', 'Give sales, operations, and finance one place to follow a customer enquiry through to payment.', 'images/landing/portfolio-order-system.webp', "Start with the enquiry | Capture what the customer asked for, track quotes and follow-ups, and convert confirmed enquiries into orders.\nTrack production and shipment | Follow artwork revisions, production, quality checks, and shipping. Use QR-based tracking and keep the current order status visible.\nClose the loop | Follow billing and payment alongside the order history so teams can see what is still outstanding.", "New order\nArtwork\nProduction\nQuality check\nShipment\nBilling\nPayment", 'Discuss a similar system ↗'),
                    $this->project('E-COMMERCE · WHITE-LABEL PROJECT', 'Custom sportswear store', 'Team buyers needed a clear way to explore products, compare options, and ask for pricing.', 'images/landing/portfolio-sportswear.webp', "ITQAN’s contribution | ITQAN planned the product information, page flow, quote-request journey, and functional requirements for a confidential client.\nThe result | The project defined a buying journey for configurable sportswear, including the details needed to request a team order quote."),
                    $this->project('MOBILE APP · FARM OPERATIONS', 'Farm Activity App', 'Farm teams can see their assigned work and record what happened in the field.', 'images/landing/portfolio-farming.webp', "What the app covers | The Bengali interface brings daily tasks, field boundaries, voice-to-text reporting, and location-stamped photos into one mobile workflow."),
                ],
            ],

            'landing_capabilities' => [
                'label' => 'FEATURED CAPABILITIES',
                'title' => 'What the software<br>helps people do.',
                'lead' => 'From studying for an exam to recording work in a field, see how features across our projects support everyday tasks.',
                'settings' => ['all_label' => 'All'],
                'items' => [
                    $this->capability('pmwaypoint.com', 'Exam preparation', 'AI exam review', 'After a PMP practice exam, learners can review explanations, see which topics need work, and get suggestions on what to practise next.', 'images/landing/capabilities/ai-exam-review.webp'),
                    $this->capability('pmwaypoint.com', 'Career tools', 'AI résumé assistant', 'Learners can import a résumé and get suggestions to clarify their experience, describe outcomes, and update sections in their own words.', 'images/landing/capabilities/ai-resume-assistant.webp'),
                    $this->capability('pmwaypoint.com', 'Community', 'AI-assisted feed moderation', 'AI helps flag posts that may contain spam or break community rules, giving moderators a starting point for review.', 'images/landing/team.jpg'),
                    $this->capability('Order management', 'White-label', 'Task templates by phase', 'Reusable templates give teams a checklist for each relevant phase, from artwork and production through quality checks and shipment.', 'images/landing/capabilities/order-task-templates.webp'),
                    $this->capability('Order management', 'White-label', 'Supplier RFQ submissions', 'Suppliers can respond to requests for quotation in their own module, so the order team can review quotes in one place.', 'images/landing/hero-laptop-poster.jpg'),
                    $this->capability('Fleetman PLUS', null, 'Location-stamped photos', 'Fleet teams can capture photos with location information, helping supervisors check where a record was created.', 'images/landing/capabilities/fleetman-photos.webp'),
                    $this->capability('Farm Activity App', null, 'Voice task logging', 'Farm workers can speak in Bangla to create a written task log on their phones. This makes logging easier for workers who find typing or writing difficult.', 'images/landing/capabilities/farm-voice-logging.webp'),
                    $this->capability('Farm Activity App', null, 'Geofenced photo capture', 'Define a field boundary and check where each work photo was taken. Captures inside the field show as locked, while captures outside show as unlocked.', 'images/landing/capabilities/farm-field-mapping.webp'),
                ],
            ],

            'landing_technology' => [
                'label' => 'TECHNOLOGY & AI',
                'title' => 'What we build with.<br>How we use AI.',
                'lead' => 'We choose tools around the work. We use AI to speed up first drafts and routine checks, then review the results with the people responsible for the work.',
                'settings' => [
                    'platforms_title' => 'Platforms & technologies',
                    'ai_title' => 'Where AI helps our team',
                ],
                'items' => array_merge(
                    array_map(
                        fn (string $name): array => [
                            'item_type' => 'logo',
                            'title' => $name,
                            'settings' => ['default_image_path' => 'images/landing/tech/' . strtolower(str_replace(['.', ' '], '', $name)) . '.png'],
                        ],
                        ['HTML5', 'CSS3', 'Python', 'Docker', 'Git', 'Linux', 'Figma', 'React', 'WordPress', 'Claude', 'Node.js', 'JavaScript', 'Drupal', 'ChatGPT', 'Java', 'PostgreSQL', 'Laravel', 'Flutter', 'Cloudflare', 'Android']
                    ),
                    [
                        ['item_type' => 'platform', 'badge' => 'code-xml', 'title' => 'Web apps', 'text' => 'HTML, CSS, JavaScript'],
                        ['item_type' => 'platform', 'badge' => 'smartphone', 'title' => 'Mobile apps', 'text' => 'Android and iOS'],
                        ['item_type' => 'platform', 'badge' => 'shopping-cart', 'title' => 'E-commerce', 'text' => 'Catalogs, quotes and orders'],
                        ['item_type' => 'platform', 'badge' => 'database', 'title' => 'ERP & data', 'text' => 'Business systems and reporting'],
                        ['item_type' => 'platform', 'badge' => 'workflow', 'title' => 'Integrations', 'text' => 'APIs and workflow automation'],
                        ['item_type' => 'platform', 'badge' => 'server', 'title' => 'Hosting', 'text' => 'Linux and cloud deployment'],
                        ['item_type' => 'ai_use', 'title' => 'Business analysis', 'text' => 'Turn workshop notes into draft requirements, group recurring issues, and flag questions for the next conversation. Analysts check the draft with the people doing the work, so teams can align on scope sooner.'],
                        ['item_type' => 'ai_use', 'title' => 'Project management', 'text' => 'Summarise progress, surface possible dependencies, and prepare action lists. Delivery leads confirm owners, dates, and risks before updates go out, leaving more time to work through blockers.'],
                        ['item_type' => 'ai_use', 'title' => 'Software development', 'text' => 'Explore implementation options, draft repetitive code, and suggest test cases or edge cases. Developers review the changes and verify them through testing before release.'],
                    ]
                ),
            ],

            'landing_process' => [
                'label' => 'HOW WE WORK',
                'title' => 'First we<br>understand.<br>Then we build.',
                'items' => [
                    ['item_type' => 'step', 'badge' => '01', 'title' => 'Listen', 'text' => 'Hear what’s getting in the way from the people closest to the work.'],
                    ['item_type' => 'step', 'badge' => '02', 'title' => 'Map', 'text' => 'Trace how work moves, who handles it, and where information gets lost.'],
                    ['item_type' => 'step', 'badge' => '03', 'title' => 'Plan', 'text' => 'Agree on what to do first, who owns it, and what success looks like.'],
                    ['item_type' => 'step', 'badge' => '04', 'title' => 'Build', 'text' => 'Design, develop, configure, or guide the agreed solution.'],
                    ['item_type' => 'step', 'badge' => '05', 'title' => 'Support', 'text' => 'Help the team put the changes into practice and improve them as needed.'],
                ],
            ],

            'landing_testimonials' => [
                'label' => 'TESTIMONIALS',
                'title' => 'What clients and<br>mentees say.',
                'items' => [
                    $this->testimonial('FLEET MANAGEMENT', 'It reduced manual follow-up and gave us better control over daily fleet operations.', 'Ashis Saraf', 'Creative Traders', 'Fleet operations'),
                    $this->testimonial('ORDER MANAGEMENT', 'It improved order tracking, reduced manual coordination, and helped our team work with better visibility.', 'Xi KIKI', 'Business Development Manager', 'Order coordination'),
                    $this->testimonial('ACCOUNTING SOFTWARE', 'Transaction entry, balances, and reports are now easier to manage and understand.', 'Md. Rafiqul Islam', 'GM, Accounts, Bashumoti Agro', 'Accounting & reporting'),
                    $this->testimonial('PROJECT MANAGEMENT COACHING', 'His guidance was practical, sincere, and career-shaping.', 'Razit Nihal', 'Project Management Mentee', 'Project coaching'),
                ],
            ],

            'landing_about' => [
                'label' => 'ABOUT ITQAN',
                'title' => 'We make work clearer',
                'lead' => 'Based in Dhaka, ITQAN Consulting helps teams find where work gets stuck and decide what to fix first. That might mean clarifying who owns each step, making reports easier to use, or building software that fits the way people work.',
                'button_text' => 'Download ITQAN catalog',
                'settings' => [
                    'button_note' => 'Coming soon',
                    'image_caption' => 'Sincere Services. Lasting Results.',
                    'story_title' => 'How we started',
                    'story_text' => "ITQAN began in November 2026 with a simple idea. Clients deserve honest advice from the first conversation through delivery. If a small process change will solve the problem, we’ll say so. When we agree to deliver something, we follow through.\nOur founder brought 15 years of experience managing projects of all sizes, including serving as project and portfolio manager for BRAC’s ERP system. That experience shaped how we work today. We listen first, agree on what needs to change, and work alongside the people who will use it.\nWe started ITQAN to build the kind of workplace we’d want to be part of. We trust each other, treat people with respect, and love what we do.",
                    'mission_title' => 'Our mission',
                    'mission_text' => 'Make practical solutions affordable and accessible, so people and organizations can solve everyday problems and spend less time on unnecessary work.',
                    'vision_title' => 'Our vision',
                    'vision_text' => 'Build products and solutions that make everyday work easier for individuals and organizations in Bangladesh and beyond.',
                    'journey_title' => 'Our journey',
                    'journey_help' => 'Scroll inside the timeline or use the up and down controls to explore the milestones.',
                    'stats_title' => 'ITQAN in numbers',
                    'principles_title' => 'What you can expect from us',
                ],
                'items' => [
                    ['item_type' => 'milestone', 'subtitle' => 'November 2026', 'title' => 'ITQAN started', 'text' => 'ITQAN Consulting started in Dhaka.'],
                    ['item_type' => 'milestone', 'subtitle' => 'February', 'title' => 'We delivered our first project.', 'text' => 'Project name to confirm.'],
                    ['item_type' => 'milestone', 'subtitle' => 'March', 'title' => 'Our team grew to three people.'],
                    ['item_type' => 'milestone', 'subtitle' => 'March or April', 'title' => 'We launched our second project.', 'text' => 'Launch month to confirm.'],
                    ['item_type' => 'milestone', 'subtitle' => 'July', 'title' => 'Our team grew to four people.'],
                    ['item_type' => 'milestone', 'subtitle' => 'October', 'title' => 'Our team had two people.', 'text' => 'Year and timeline placement to confirm.'],
                    ['item_type' => 'stat', 'title' => '7', 'text' => 'Projects worked on', 'subtitle' => 'Since November 2026'],
                    ['item_type' => 'stat', 'title' => '267+', 'text' => 'Features delivered', 'subtitle' => 'Across our projects'],
                    ['item_type' => 'stat', 'title' => '5', 'text' => 'Clients served', 'subtitle' => 'Across the USA, China, and Bangladesh'],
                    ['item_type' => 'principle', 'badge' => 'message-circle-check', 'title' => 'Honest advice', 'text' => 'If a simpler fix will do, we’ll tell you.'],
                    ['item_type' => 'principle', 'badge' => 'clipboard-check', 'title' => 'Clear commitments', 'text' => 'We agree on what we’ll deliver and who’s responsible.'],
                    ['item_type' => 'principle', 'badge' => 'users', 'title' => 'Support through delivery', 'text' => 'We work with your team to put the change into practice.'],
                ],
            ],

            'landing_founder' => [
                'label' => 'FOUNDER & CHIEF CONSULTANT',
                'title' => 'Md Aminul Islam, PMP®',
                'description' => 'Aminul has 15+ years in ERP, digital products, and PMO leadership, with roles at BRAC IT, Synesis IT, and TechnoNext. His past work includes leading BRAC’s ERP rollout, assessing SAP and migrating a student information system for BRAC University, and supporting CartUp’s e-commerce delivery.',
                'button_text' => 'Download founder profile',
                'settings' => [
                    'button_note' => 'Coming soon',
                    'profile_url' => '/starpmaminul',
                    'linkedin_url' => 'https://www.linkedin.com/in/starpmaminul/',
                    'stats_title' => 'Experience in numbers',
                ],
                'items' => [
                    ['item_type' => 'stat', 'badge' => 'briefcase-business', 'title' => '15+', 'text' => 'Years in technology delivery'],
                    ['item_type' => 'stat', 'badge' => 'users', 'title' => '90,000+', 'text' => 'BRAC ERP users'],
                    ['item_type' => 'stat', 'badge' => 'map-pin', 'title' => '3,200+', 'text' => 'BRAC ERP locations'],
                ],
            ],

            'landing_faq' => [
                'title' => 'Before we start',
                'items' => [
                    ['item_type' => 'faq', 'title' => 'Can we start before we have a clear scope?', 'text' => 'Yes. We can speak with your team, map the process, and help you decide what’s worth doing first.'],
                    ['item_type' => 'faq', 'title' => 'Can ITQAN work with our existing team?', 'text' => 'Yes. We can advise on scope and delivery or work alongside your team on design, development, QA, and project support.'],
                    ['item_type' => 'faq', 'title' => 'What if we already have software in place?', 'text' => 'We can review how it fits your workflow and where a change to reporting, approvals, or training could help.'],
                    ['item_type' => 'faq', 'title' => 'Can we engage ITQAN for ongoing support?', 'text' => 'Yes. We can agree on a regular support arrangement around your priorities, capacity, and expected outcomes.'],
                ],
            ],

            'landing_contact' => [
                'label' => 'CONTACT ITQAN',
                'title' => 'Tell us where work gets stuck.',
                'lead' => 'Share what’s happening and what you’d like to improve.',
                'button_text' => 'Send enquiry ↗',
                'settings' => [
                    'location' => 'Dhaka, Bangladesh',
                    'phones' => 'WhatsApp | +880 1742 110660',
                    'linkedin_text' => 'ITQAN on LinkedIn ↗',
                    'linkedin_url' => 'https://www.linkedin.com/company/itqanconsulting-bd/',
                    'facebook_text' => 'Facebook ↗',
                    'facebook_url' => 'https://www.facebook.com/share/1Deurc9eqD/?mibextid=wwXIfr',
                    'form_title' => 'Send an enquiry',
                    'topics' => "Consulting\nSoftware & websites\nERP & automation\nProduct enquiry\nOther",
                ],
            ],

            // Added after the first release, so it is listed last here but placed
            // right after Testimonials (1090) and before About (1100) on the page.
            'landing_insights' => [
                // Hidden on the home page: Insights is reached from the top navigation
                'is_active' => false,
                'sort_order' => 1095,
                'label' => 'INSIGHTS',
                'title' => 'Notes from real<br>project work.',
                'lead' => 'Short lessons from our work in software delivery, AI, and business operations.',
                'button_text' => 'View all insights',
                'button_url' => '/insights',
                'settings' => [
                    'count' => '3',
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function service(string $icon, string $title, string $text, string $details, string $points, ?string $image = null): array
    {
        return [
            'item_type' => 'service',
            'badge' => $icon,
            'title' => $title,
            'text' => $text,
            'settings' => array_filter(['default_image_path' => $image]) + [
                'details_title' => 'What’s included',
                'details_text' => $details,
                'details_points' => $points,
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function situation(string $problem, string $heading, string $text, string $tags): array
    {
        return [
            'item_type' => 'situation',
            'title' => $problem,
            'subtitle' => $heading,
            'text' => $text,
            'button_text' => 'Discuss this problem ↗',
            'button_url' => '#contact',
            'settings' => ['tags' => $tags],
        ];
    }

    /** @return array<string,mixed> */
    private function project(string $category, string $title, string $text, string $image, string $blocks, string $steps = '', ?string $link = null): array
    {
        return [
            'item_type' => 'project',
            'badge' => $category,
            'title' => $title,
            'text' => $text,
            'button_text' => $link,
            'button_url' => $link ? '#contact' : null,
            'settings' => [
                'default_image_path' => $image,
                'details_title' => 'Read the case study',
                'details_blocks' => $blocks,
                'steps' => $steps,
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function capability(string $project, ?string $area, string $title, string $text, string $image): array
    {
        return [
            'item_type' => 'capability',
            'badge' => $project,
            'subtitle' => $area,
            'title' => $title,
            'text' => $text,
            'settings' => ['default_image_path' => $image],
        ];
    }

    /** @return array<string,mixed> */
    private function testimonial(string $category, string $quote, string $name, string $role, string $shortLabel): array
    {
        return [
            'item_type' => 'testimonial',
            'badge' => $category,
            'text' => $quote,
            'title' => $name,
            'subtitle' => $role,
            'settings' => [
                'short_label' => $shortLabel,
            ],
        ];
    }
}
