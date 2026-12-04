<?php

namespace Database\Seeders;

use App\Models\Insight;
use Illuminate\Database\Seeder;

/**
 * Sample Insights stories from the prototype. Safe to run again:
 * a story whose slug already exists is left as it is.
 */
class InsightSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->stories() as $index => $story) {
            $insight = Insight::query()->firstOrCreate(
                ['slug' => $story['slug']],
                array_merge($story, [
                    'is_featured' => $index === 0,
                    'is_active' => true,
                    'published_on' => now()->subDays($index)->toDateString(),
                ])
            );

            // Stories created before default images existed get their default now.
            // image_path holds only an admin upload and is never seeded.
            if (! $insight->default_image_path) {
                $insight->update(['default_image_path' => $story['default_image_path']]);
            }
        }
    }

    /** @return array<int,array<string,mixed>> */
    private function stories(): array
    {
        return [
            [
                'slug' => 'ai-in-daily-project-work',
                'default_image_path' => 'images/landing/hero-laptop-poster.jpg',
                'title' => 'Where AI fits in daily project work',
                'category' => 'Trends',
                'topic' => 'AI & automation',
                'reading_minutes' => 3,
                'excerpt' => 'Start with meeting notes, status updates, and requirements. Keep the decisions with the people doing the work.',
                'body' => "## Start with one repeatable task\nPick a task that happens every week, such as turning meeting notes into a list of actions. Give the assistant the notes and a simple format covering the action, owner, and due date. Ask it to flag missing information so the team can fill in the gaps.\n## Check the draft against the source\nLet someone who attended the meeting confirm the decisions and assignments. Use only information your team has approved for the tool, and record the final actions in the system the team already uses.\n## Measure whether it helps\nCompare the time spent preparing and checking the update with your existing workflow. Keep the pilot if the team saves time and the updates are still accurate.",
            ],
            [
                'slug' => 'pm-waypoint-product-preview',
                'default_image_path' => 'images/landing/product-circlimark.webp',
                'title' => 'A first look at PM Waypoint',
                'category' => 'News',
                'topic' => 'Product updates',
                'reading_minutes' => 2,
                'excerpt' => 'See how exam practice, structured learning, and peer discussions fit into one product concept.',
                'body' => "## Practice with a purpose\nThe preview starts with exam practice. A learner can answer questions, review the reasoning, and use the results to choose which topics to work on next.\n## Connect practice to learning\nThe concept also brings together courses, community discussions, and events. These give learners a place to ask questions and keep a record of their progress.",
            ],
            [
                'slug' => 'order-tracking-handoffs',
                'default_image_path' => 'images/landing/portfolio-order-system.webp',
                'title' => 'Make order handoffs easier to follow',
                'category' => 'Articles',
                'topic' => 'Software delivery',
                'reading_minutes' => 3,
                'excerpt' => 'Give each stage an owner, an exit condition, and a visible next action.',
                'body' => "## Follow a real order\nTrace one order from enquiry to payment. For each stage, ask who owns it, what information they need, and what tells the next team it is ready. Pay particular attention to work that moves through chat or spreadsheets.\n## Agree on what “ready” means\nFor artwork, that could mean the latest version is approved and linked to the order. For shipment, it might mean quality checks are complete and the delivery address is confirmed. Make those conditions visible in the order record.\n## Show the next action\nA useful dashboard makes exceptions easy to spot. Show overdue approvals, orders missing information, and the name of the person who can move each item forward.",
            ],
            [
                'slug' => 'before-investing-in-erp',
                'default_image_path' => 'images/landing/testimonial-planning.jpg',
                'title' => 'Three questions to ask before choosing an ERP',
                'category' => 'Articles',
                'topic' => 'ERP & operations',
                'reading_minutes' => 3,
                'excerpt' => 'Map the workflow, check the data, and decide who will run the system after launch.',
                'body' => "## What needs to change?\nWalk through the current process with the people who use it. Write down delays, duplicate entry, and approvals that cannot be traced. Use that list to compare options against real needs.\n## What data can you trust?\nCheck a sample of customer, supplier, and product records. Decide who will clean duplicate and incomplete records before migration.\n## Who owns the rollout?\nChoose a point person for each team. Give them time to test representative workflows, collect feedback, and support colleagues during the change.",
            ],
            [
                'slug' => 'field-work-mobile',
                'default_image_path' => 'images/landing/portfolio-farming.webp',
                'title' => 'Design for the people doing field work',
                'category' => 'Trends',
                'topic' => 'Mobile operations',
                'reading_minutes' => 2,
                'excerpt' => 'Voice entry and location-stamped photos can make field reporting easier to complete.',
                'body' => "## Start where the work happens\nObserve how people record their work in the field. Consider connectivity, preferred language, and how much time they have to enter information. Use those constraints to decide which steps belong on the phone.\n## Make each entry useful to the next person\nA short voice note or a photo with the right field and time can give a supervisor context to review a task. Show the worker what was captured and let them correct an entry before it is submitted.",
            ],
        ];
    }
}
