<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Items are now reordered by drag and drop in the admin, which saves the
 * order as 10, 20, 30... per section and item type. This renumbers the
 * existing items once the same way, keeping the order visitors see today
 * (sort_order, then id), so earlier ties such as two items at 40 are gone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $groups = DB::table('home_section_items')
                ->orderBy('home_section_id')->orderBy('item_type')->orderBy('sort_order')->orderBy('id')
                ->get(['id', 'home_section_id', 'item_type'])
                ->groupBy(fn ($item) => $item->home_section_id . '|' . $item->item_type);

            foreach ($groups as $items) {
                foreach ($items->values() as $index => $item) {
                    DB::table('home_section_items')->where('id', $item->id)->update(['sort_order' => ($index + 1) * 10]);
                }
            }
        });
    }

    public function down(): void
    {
        // Nothing to undo: the visible order is the same before and after.
    }
};
