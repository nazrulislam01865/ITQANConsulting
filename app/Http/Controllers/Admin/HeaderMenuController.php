<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MenuItemRequest;
use App\Models\NavigationMenuItem;
use App\Services\Admin\NavigationMenuService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Links in the site header. Links of the old website (switched off, saved
 * as route names instead of addresses) stay in the database but are not
 * listed here.
 */
class HeaderMenuController extends Controller
{
    public function index(): View
    {
        return view('admin.menus.header', [
            'items' => NavigationMenuItem::query()->currentSite()->ordered()->get(),
        ]);
    }

    public function store(MenuItemRequest $request, NavigationMenuService $service): RedirectResponse
    {
        $item = $service->create($request->validated());

        return $this->backTo($item, 'Link added at the end of the menu.');
    }

    public function update(MenuItemRequest $request, NavigationMenuItem $menuItem, NavigationMenuService $service): RedirectResponse
    {
        $service->update($menuItem, $request->validated());

        return $this->backTo($menuItem, 'Link saved.');
    }

    public function destroy(NavigationMenuItem $menuItem, NavigationMenuService $service): RedirectResponse
    {
        $service->delete($menuItem);

        return redirect()->to(route('admin.header-menu.index') . '#links')->with('list_success', 'Link deleted.');
    }

    private function backTo(NavigationMenuItem $item, string $message): RedirectResponse
    {
        return redirect()
            ->to(route('admin.header-menu.index') . '#link-' . $item->id)
            ->with('list_success', $message)
            ->with('highlight_item', $item->id);
    }
}
