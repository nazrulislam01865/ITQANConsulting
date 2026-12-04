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

            if (HomeSection::query()->where('section_key', $key)->exists()) {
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
                    'note_label' => 'THE FIRST STEP',
                    'note_title' => 'Find where work gets stuck',
                    'note_url' => '#clarity',
                ],
                'items' => [
                    ['item_type' => 'button', 'button_text' => 'Start a conversation', 'button_url' => '#contact', 'button_class' => 'blue', 'badge' => '↗'],
                    ['item_type' => 'button', 'button_text' => 'See our work', 'button_url' => '#work', 'button_class' => 'outline', 'badge' => '↓'],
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
                    $this->service('◎', 'Consulting & Business Clarity', 'Map how work happens and leave with clear roles, requirements, and a plan.', 'We interview the people who do the work, trace decisions and handoffs, and agree which problems need attention first.', "Current and proposed workflow maps\nRequirements and decision notes\nSOPs and responsibility matrix\nA prioritized improvement plan"),
                    $this->service('↗', 'Project & Product Support', 'Bring priorities, risks, and decisions into view so your team can deliver with fewer surprises.', 'We assess delivery health and help the team set priorities, manage dependencies, and make decisions on schedule.', "Roadmap and backlog\nDelivery plan and status reporting\nRisk and dependency review\nProject audit or recovery plan"),
                    $this->service('◇', 'Software & Web Development', 'Design and build websites, portals, and custom tools around the people who use them.', 'We map user journeys, agree on essential features, prototype key screens, and build and test the solution.', "Website, web application, or portal\nUX flows and interface designs\nTest and launch plan\nDocumentation and handover"),
                    $this->service('⌘', 'ERP & Automation', 'Connect records, approvals, and reports so teams spend less time chasing updates.', 'We map how data moves between teams, define requirements for controls and reporting, and plan a rollout that fits the business.', "ERP scope and module map\nAutomation and approval workflows\nReporting requirements\nRollout and adoption support"),
                    $this->service('✧', 'Training & Coaching', 'Build skills in project management, business analysis, and everyday delivery through practical exercises.', 'We assess current skills, tailor sessions around everyday examples, and give learners exercises they can take back to work.', "Tailored workshops and coaching\nExercises and templates\nTeam learning plan\nFollow-up guidance"),
                    $this->service('⊕', 'Dedicated Team Support', 'Add project, design, development, or QA support when your team needs more capacity.', 'We define roles, ownership, working hours, and reporting before onboarding people into your existing delivery process.', "Role and onboarding plan\nProject, analysis, design, development, or QA support\nRegular progress reporting\nHandover and continuity plan"),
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
                    $this->project('FLEET OPERATIONS', 'Fleetman PLUS', 'Fleet records and follow-up needed a clearer daily routine.'),
                    $this->project('BUSINESS OPERATIONS · WHITE-LABEL PROJECT', 'Inquiry & Order Management System', 'Give sales, operations, and finance one place to follow a customer enquiry through to payment.'),
                    $this->project('E-COMMERCE · WHITE-LABEL PROJECT', 'Custom sportswear store', 'Team buyers needed a clear way to explore products, compare options, and ask for pricing.'),
                    $this->project('MOBILE APP · FARM OPERATIONS', 'Farm Activity App', 'Farm teams can see their assigned work and record what happened in the field.'),
                ],
            ],

            'landing_capabilities' => [
                'label' => 'FEATURED CAPABILITIES',
                'title' => 'What the software<br>helps people do.',
                'lead' => 'From studying for an exam to recording work in a field, see how features across our projects support everyday tasks.',
                'settings' => ['all_label' => 'All'],
                'items' => [
                    $this->capability('pmwaypoint.com', 'Exam preparation', 'AI exam review', 'After a PMP practice exam, learners can review explanations, see which topics need work, and get suggestions on what to practise next.'),
                    $this->capability('pmwaypoint.com', 'Career tools', 'AI résumé assistant', 'Learners can import a résumé and get suggestions to clarify their experience, describe outcomes, and update sections in their own words.'),
                    $this->capability('pmwaypoint.com', 'Community', 'AI-assisted feed moderation', 'AI helps flag posts that may contain spam or break community rules, giving moderators a starting point for review.'),
                    $this->capability('Order management', 'White-label', 'Task templates by phase', 'Reusable templates give teams a checklist for each relevant phase, from artwork and production through quality checks and shipment.'),
                    $this->capability('Order management', 'White-label', 'Supplier RFQ submissions', 'Suppliers can respond to requests for quotation in their own module, so the order team can review quotes in one place.'),
                    $this->capability('Fleetman PLUS', null, 'Location-stamped photos', 'Fleet teams can capture photos with location information, helping supervisors check where a record was created.'),
                    $this->capability('Farm Activity App', null, 'Voice task logging', 'Farm workers can speak in Bangla to create a written task log on their phones. This makes logging easier for workers who find typing or writing difficult.'),
                    $this->capability('Farm Activity App', null, 'Geofenced photo capture', 'Define a field boundary and check where each work photo was taken. Captures inside the field show as locked, while captures outside show as unlocked.'),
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
                        fn (string $name): array => ['item_type' => 'logo', 'title' => $name],
                        ['HTML5', 'CSS3', 'Python', 'Docker', 'Git', 'Linux', 'Figma', 'React', 'WordPress', 'Claude', 'Node.js', 'JavaScript', 'Drupal', 'ChatGPT', 'Java', 'PostgreSQL', 'Laravel', 'Flutter', 'Cloudflare', 'Android']
                    ),
                    [
                        ['item_type' => 'platform', 'badge' => '</>', 'title' => 'Web apps', 'text' => 'HTML, CSS, JavaScript'],
                        ['item_type' => 'platform', 'badge' => '▯', 'title' => 'Mobile apps', 'text' => 'Android and iOS'],
                        ['item_type' => 'platform', 'badge' => '↗', 'title' => 'E-commerce', 'text' => 'Catalogs, quotes and orders'],
                        ['item_type' => 'platform', 'badge' => '⌘', 'title' => 'ERP & data', 'text' => 'Business systems and reporting'],
                        ['item_type' => 'platform', 'badge' => '⇄', 'title' => 'Integrations', 'text' => 'APIs and workflow automation'],
                        ['item_type' => 'platform', 'badge' => '◇', 'title' => 'Hosting', 'text' => 'Linux and cloud deployment'],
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
                'title' => 'Good teams deserve clearer ways to work.',
                'lead' => 'From Dhaka, we help teams find where work gets stuck and fix it with clearer handoffs, better reporting, or software that fits how they work.',
                'button_text' => 'Download ITQAN catalog',
                'settings' => [
                    'button_note' => 'Coming soon',
                    'image_caption' => 'Sincere Services. Lasting Results.',
                    'stats_title' => 'ITQAN in numbers',
                    'principles_title' => 'What you can expect from us',
                ],
                'items' => [
                    ['item_type' => 'stat', 'title' => '7', 'text' => 'Projects worked on', 'subtitle' => 'Since November 2026'],
                    ['item_type' => 'stat', 'title' => '267+', 'text' => 'Features delivered'],
                    ['item_type' => 'stat', 'title' => '5', 'text' => 'Clients served', 'subtitle' => 'USA, China & Bangladesh'],
                    ['item_type' => 'principle', 'badge' => '✓', 'title' => 'Honest advice', 'text' => 'If a small process change solves the problem, we’ll say so.'],
                    ['item_type' => 'principle', 'badge' => '◎', 'title' => 'Clear commitments', 'text' => 'We agree on what needs to change, who does what, and how we’ll know it’s working.'],
                    ['item_type' => 'principle', 'badge' => '⇄', 'title' => 'Support through delivery', 'text' => 'We work alongside your team to put the change into practice and help people use it.'],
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
                ],
                'items' => [
                    ['item_type' => 'stat', 'title' => '15+', 'text' => 'Years in technology delivery'],
                    ['item_type' => 'stat', 'title' => '90,000+', 'text' => 'BRAC ERP users'],
                    ['item_type' => 'stat', 'title' => '3,200+', 'text' => 'BRAC ERP locations'],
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
                    'linkedin_text' => 'ITQAN on LinkedIn ↗',
                    'linkedin_url' => 'https://www.linkedin.com/company/itqan-consulting/',
                    'form_title' => 'Send an enquiry',
                    'topics' => "Consulting\nSoftware & websites\nERP & automation\nProduct enquiry\nOther",
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    private function service(string $icon, string $title, string $text, string $details, string $points): array
    {
        return [
            'item_type' => 'service',
            'badge' => $icon,
            'title' => $title,
            'text' => $text,
            'settings' => [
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
    private function project(string $category, string $title, string $text): array
    {
        return [
            'item_type' => 'project',
            'badge' => $category,
            'title' => $title,
            'text' => $text,
            'button_text' => 'Read the case study',
            'button_url' => '#contact',
        ];
    }

    /** @return array<string,mixed> */
    private function capability(string $project, ?string $area, string $title, string $text): array
    {
        return [
            'item_type' => 'capability',
            'badge' => $project,
            'subtitle' => $area,
            'title' => $title,
            'text' => $text,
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
                'image_note' => 'Illustrative photo',
            ],
        ];
    }
}
