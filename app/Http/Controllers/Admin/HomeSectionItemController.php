<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSectionItemRequest;
use App\Http\Requests\Admin\ReorderHomeSectionItemsRequest;
use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Services\Admin\HomePageAdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Items of a home page section. After every change the admin goes back to
 * the section page at the item (or its list) instead of the top, with the
 * message shown next to that list and the changed row highlighted.
 */
class HomeSectionItemController extends Controller
{
    public function store(HomeSectionItemRequest $request, HomeSection $section, HomePageAdminService $service): RedirectResponse
    {
        $this->ensureCurrentDesign($section);
        $item = $service->createItem($section, $request->validated(), $request->file('image'));

        return $this->backToItem($item, 'Item added at the end of the list.');
    }

    public function update(HomeSectionItemRequest $request, HomeSectionItem $item, HomePageAdminService $service): RedirectResponse
    {
        $this->ensureCurrentDesign($item->section);
        $service->updateItem($item, $request->validated(), $request->file('image'));

        return $this->backToItem($item, 'Item saved.');
    }

    public function destroy(HomeSectionItem $item, HomePageAdminService $service): RedirectResponse
    {
        $section = $item->section;
        $this->ensureCurrentDesign($section);
        $type = $item->item_type;
        $service->deleteItem($item);

        return redirect()
            ->to(route('admin.home.sections.edit', $section) . '#items-' . $type)
            ->with('items_success', 'Item deleted.')
            ->with('items_success_list', $type);
    }

    /** Saves the order of one list after a drag and drop or a Move up / Move down. */
    public function reorder(ReorderHomeSectionItemsRequest $request, HomeSection $section, HomePageAdminService $service): JsonResponse|RedirectResponse
    {
        $this->ensureCurrentDesign($section);
        $type = $request->validated('item_type');
        $saved = $service->reorderItems($section, $type, $request->validated('ids'));

        if ($request->expectsJson()) {
            return $saved
                ? response()->json(['message' => 'Order saved.'])
                : response()->json(['message' => 'The list changed in the meantime. Reload the page and try again.'], 409);
        }

        return redirect()
            ->to(route('admin.home.sections.edit', $section) . '#items-' . $type)
            ->with('items_success', $saved ? 'Order saved.' : 'The list changed in the meantime. Please try again.')
            ->with('items_success_list', $type);
    }

    /** Items of the old design's sections are no longer edited here. */
    private function ensureCurrentDesign(HomeSection $section): void
    {
        abort_unless(is_array(config('landing.sections.' . $section->section_key)), 404);
    }

    private function backToItem(HomeSectionItem $item, string $message): RedirectResponse
    {
        return redirect()
            ->to(route('admin.home.sections.edit', $item->home_section_id) . '#item-' . $item->id)
            ->with('items_success', $message)
            ->with('items_success_list', $item->item_type)
            ->with('highlight_item', $item->id);
    }
}
