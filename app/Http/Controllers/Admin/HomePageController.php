<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSectionRequest;
use App\Models\HomeSection;
use App\Services\Admin\HomePageAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class HomePageController extends Controller
{
    public function index(): View
    {
        $prefix = (string) config('landing.prefix', 'landing_');
        [$landingSections, $oldSections] = HomeSection::query()
            ->withCount('items')
            ->ordered()
            ->get()
            ->partition(fn (HomeSection $section): bool => str_starts_with($section->section_key, $prefix));

        return view('admin.home.index', [
            'landingSections' => $landingSections,
            'oldSections' => $oldSections,
        ]);
    }

    public function edit(HomeSection $section): View
    {
        $section->load('items');

        return view('admin.home.edit-section', [
            'section' => $section,
            'routes' => $this->editableRoutes(),
            // Field list for new home page sections; null for old design sections.
            'definition' => config('landing.sections.' . $section->section_key),
        ]);
    }

    public function update(HomeSectionRequest $request, HomeSection $section, HomePageAdminService $service): RedirectResponse
    {
        $service->updateSection(
            $section,
            $request->validated(),
            $request->file('founder_image'),
            $request->file('qr_image'),
            $request->file('images', [])
        );

        return back()->with('success', 'Home section updated successfully.');
    }

    /** @return array<int,string> */
    private function editableRoutes(): array
    {
        return ['home', 'services', 'works', 'catalog', 'about', 'contact'];
    }
}
