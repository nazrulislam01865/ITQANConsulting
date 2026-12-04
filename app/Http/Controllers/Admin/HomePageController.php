<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomeSectionRequest;
use App\Models\HomeSection;
use App\Services\Admin\HomePageAdminService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The home page sections of the site (the "landing_" rows, defined in
 * config/landing.php). Sections of the old design are switched off and
 * cannot be opened here any more.
 */
class HomePageController extends Controller
{
    public function index(): View
    {
        return view('admin.home.index', [
            'sections' => HomeSection::query()->landing()->withCount('items')->ordered()->get(),
        ]);
    }

    public function edit(HomeSection $section): View
    {
        $definition = $this->definition($section);
        $section->load('items');

        return view('admin.home.edit-section', [
            'section' => $section,
            'definition' => $definition,
        ]);
    }

    public function update(HomeSectionRequest $request, HomeSection $section, HomePageAdminService $service): RedirectResponse
    {
        $this->definition($section);

        $service->updateSection($section, $request->validated(), $request->file('images', []));

        return redirect()
            ->route('admin.home.sections.edit', $section)
            ->with('success', 'Section saved.');
    }

    /** @return array<string,mixed> */
    private function definition(HomeSection $section): array
    {
        $definition = config('landing.sections.' . $section->section_key);
        abort_unless(is_array($definition), 404);

        return $definition;
    }
}
