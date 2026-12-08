<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * About section redesign (story, mission and vision, journey timeline, numbers,
 * promises). Content that was edited in the admin is kept: old wording is only
 * replaced while it still equals the earlier default, and new fields are only
 * filled while they are empty. The photo shows the upload, else the placeholder:
 * a stored value that is still exactly the old shipped picture is cleared here
 * (a real upload is never touched).
 */
return new class extends Migration
{
    private const NEW_SETTINGS = [
        'story_title' => 'How we started',
        'story_text' => "ITQAN began in November 2026 with a simple idea. Clients deserve honest advice from the first conversation through delivery. If a small process change will solve the problem, we’ll say so. When we agree to deliver something, we follow through.\nOur founder brought 15 years of experience managing projects of all sizes, including serving as project and portfolio manager for BRAC’s ERP system. That experience shaped how we work today. We listen first, agree on what needs to change, and work alongside the people who will use it.\nWe started ITQAN to build the kind of workplace we’d want to be part of. We trust each other, treat people with respect, and love what we do.",
        'mission_title' => 'Our mission',
        'mission_text' => 'Make practical solutions affordable and accessible, so people and organizations can solve everyday problems and spend less time on unnecessary work.',
        'vision_title' => 'Our vision',
        'vision_text' => 'Build products and solutions that make everyday work easier for individuals and organizations in Bangladesh and beyond.',
        'journey_title' => 'Our journey',
        'journey_help' => 'Scroll inside the timeline or use the up and down controls to explore the milestones.',
    ];

    private const MILESTONES = [
        ['November 2026', 'ITQAN started', 'ITQAN Consulting started in Dhaka.'],
        ['February', 'We delivered our first project.', 'Project name to confirm.'],
        ['March', 'Our team grew to three people.', null],
        ['March or April', 'We launched our second project.', 'Launch month to confirm.'],
        ['July', 'Our team grew to four people.', null],
        ['October', 'Our team had two people.', 'Year and timeline placement to confirm.'],
    ];

    /** old default text => new text, per item column */
    private const REWORDED = [
        'title' => ['section' => ['Good teams deserve clearer ways to work.' => 'We make work clearer']],
        'lead' => ['section' => ['From Dhaka, we help teams find where work gets stuck and fix it with clearer handoffs, better reporting, or software that fits how they work.' => 'Based in Dhaka, ITQAN Consulting helps teams find where work gets stuck and decide what to fix first. That might mean clarifying who owns each step, making reports easier to use, or building software that fits the way people work.']],
    ];

    private const PRINCIPLES = [
        'Honest advice' => ['If a small process change solves the problem, we’ll say so.', 'If a simpler fix will do, we’ll tell you.', 'message-circle-check', 'badge-check'],
        'Clear commitments' => ['We agree on what needs to change, who does what, and how we’ll know it’s working.', 'We agree on what we’ll deliver and who’s responsible.', 'clipboard-check', 'handshake'],
        'Support through delivery' => ['We work alongside your team to put the change into practice and help people use it.', 'We work with your team to put the change into practice.', 'users', 'life-buoy'],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('home_sections') || ! Schema::hasTable('home_section_items')) {
            return;
        }

        $section = DB::table('home_sections')->where('section_key', 'landing_about')->first();

        if (! $section) {
            return;
        }

        $update = ['updated_at' => now()];

        foreach (self::REWORDED as $column => $map) {
            $new = $map['section'][trim((string) $section->{$column})] ?? null;

            if ($new !== null) {
                $update[$column] = $new;
            }
        }

        $settings = json_decode((string) $section->settings, true) ?: [];

        foreach (self::NEW_SETTINGS as $key => $value) {
            if (trim((string) ($settings[$key] ?? '')) === '') {
                $settings[$key] = $value;
            }
        }

        if (($settings['image'] ?? null) === 'images/landing/testimonial-collaboration.jpg') {
            $settings['image'] = null;
        }

        $update['settings'] = json_encode($settings, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        DB::table('home_sections')->where('id', $section->id)->update($update);

        $items = DB::table('home_section_items')->where('home_section_id', $section->id);

        if (! (clone $items)->where('item_type', 'milestone')->exists()) {
            $order = (int) (clone $items)->max('sort_order');

            foreach (self::MILESTONES as [$date, $title, $note]) {
                DB::table('home_section_items')->insert([
                    'home_section_id' => $section->id,
                    'item_type' => 'milestone',
                    'subtitle' => $date,
                    'title' => $title,
                    'text' => $note,
                    'sort_order' => ++$order,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('home_section_items')
            ->where('home_section_id', $section->id)->where('item_type', 'stat')
            ->where('text', 'Features delivered')->where(fn ($q) => $q->whereNull('subtitle')->orWhere('subtitle', ''))
            ->update(['subtitle' => 'Across our projects', 'updated_at' => now()]);

        DB::table('home_section_items')
            ->where('home_section_id', $section->id)->where('item_type', 'stat')
            ->where('text', 'Clients served')->where('subtitle', 'USA, China & Bangladesh')
            ->update(['subtitle' => 'Across the USA, China, and Bangladesh', 'updated_at' => now()]);

        foreach (self::PRINCIPLES as $title => [$oldText, $newText, $newIcon, $oldIcon]) {
            DB::table('home_section_items')
                ->where('home_section_id', $section->id)->where('item_type', 'principle')
                ->where('title', $title)->where('text', $oldText)
                ->update(['text' => $newText, 'updated_at' => now()]);

            DB::table('home_section_items')
                ->where('home_section_id', $section->id)->where('item_type', 'principle')
                ->where('title', $title)->where('badge', $oldIcon)
                ->update(['badge' => $newIcon, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Nothing to undo: everything can be changed in Admin > Home Page.
    }
};
