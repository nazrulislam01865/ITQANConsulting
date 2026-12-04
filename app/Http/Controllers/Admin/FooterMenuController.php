<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FooterMenuItemRequest;
use App\Models\FooterMenuItem;
use App\Services\Admin\FooterMenuService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Footer links, in groups (Company, Services, Explore, Get in touch...).
 * Links of the old website stay in the database but are not listed here.
 */
class FooterMenuController extends Controller
{
    public function index(): View
    {
        $items = FooterMenuItem::query()->currentSite()->ordered()->get();

        return view('admin.menus.footer', [
            'groups' => $items->groupBy('group_key'),
            'groupOptions' => $items->pluck('group_title', 'group_key')->all(),
            'newGroup' => FooterMenuItemRequest::NEW_GROUP,
        ]);
    }

    public function store(FooterMenuItemRequest $request, FooterMenuService $service): RedirectResponse
    {
        $item = $service->create($request->validated());

        return $this->backTo($item, 'Link added at the end of its group.');
    }

    public function update(FooterMenuItemRequest $request, FooterMenuItem $menuItem, FooterMenuService $service): RedirectResponse
    {
        $service->update($menuItem, $request->validated());

        return $this->backTo($menuItem, 'Link saved.');
    }

    public function destroy(FooterMenuItem $menuItem, FooterMenuService $service): RedirectResponse
    {
        $group = $menuItem->group_key;
        $service->delete($menuItem);

        return redirect()->to(route('admin.footer-menu.index') . '#group-' . $group)->with('list_success', 'Link deleted.');
    }

    private function backTo(FooterMenuItem $item, string $message): RedirectResponse
    {
        return redirect()
            ->to(route('admin.footer-menu.index') . '#link-' . $item->id)
            ->with('list_success', $message)
            ->with('highlight_item', $item->id);
    }
}
