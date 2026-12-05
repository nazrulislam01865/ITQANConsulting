<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The site's icons now come from one line-icon set (config/icons.php, Lucide).
 * Icon boxes that still hold their original text symbol get the matching icon
 * name. Anything typed in the admin since then stays as it is.
 */
return new class extends Migration
{
    /** item type => [title or button text => [original symbol, icon name]] */
    private const ICONS = [
        'platform' => [
            'Web apps' => ['</>', 'code-xml'],
            'Mobile apps' => ['▯', 'smartphone'],
            'E-commerce' => ['↗', 'shopping-cart'],
            'ERP & data' => ['⌘', 'database'],
            'Integrations' => ['⇄', 'workflow'],
            'Hosting' => ['◇', 'server'],
        ],
        'service' => [
            'Consulting & Business Clarity' => ['◎', 'compass'],
            'Project & Product Support' => ['↗', 'square-kanban'],
            'Software & Web Development' => ['◇', 'code-xml'],
            'ERP & Automation' => ['⌘', 'workflow'],
            'Training & Coaching' => ['✧', 'graduation-cap'],
            'Dedicated Team Support' => ['⊕', 'users'],
        ],
        'principle' => [
            'Honest advice' => ['✓', 'badge-check'],
            'Clear commitments' => ['◎', 'handshake'],
            'Support through delivery' => ['⇄', 'life-buoy'],
        ],
        'button' => [
            'Start a conversation' => ['↗', 'arrow-up-right'],
            'See our work' => ['↓', 'arrow-down'],
        ],
    ];

    public function up(): void
    {
        $this->swap(fn (array $pair) => $pair);
    }

    public function down(): void
    {
        $this->swap(fn (array $pair) => array_reverse($pair));
    }

    private function swap(callable $direction): void
    {
        if (! Schema::hasTable('home_section_items')) {
            return;
        }

        foreach (self::ICONS as $type => $items) {
            foreach ($items as $name => $pair) {
                [$from, $to] = $direction($pair);
                $column = $type === 'button' ? 'button_text' : 'title';

                DB::table('home_section_items')
                    ->where('item_type', $type)
                    ->where($column, $name)
                    ->where('badge', $from)
                    ->update(['badge' => $to, 'updated_at' => now()]);
            }
        }
    }
};
