<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InsightRequest;
use App\Models\Insight;
use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class InsightController extends Controller
{
    public function __construct(private readonly ImageUploadService $imageUploadService)
    {
    }

    public function index(): View
    {
        return view('admin.insights.index', [
            'insights' => Insight::query()->orderByDesc('published_on')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.insights.form', [
            'insight' => new Insight(['category' => 'Articles', 'is_active' => true, 'published_on' => now()]),
            'categories' => Insight::CATEGORIES,
        ]);
    }

    public function store(InsightRequest $request): RedirectResponse
    {
        $insight = Insight::query()->create($this->data($request));

        return redirect()->route('admin.insights.edit', $insight)->with('success', 'Story created.');
    }

    public function edit(Insight $insight): View
    {
        return view('admin.insights.form', [
            'insight' => $insight,
            'categories' => Insight::CATEGORIES,
        ]);
    }

    public function update(InsightRequest $request, Insight $insight): RedirectResponse
    {
        $insight->update($this->data($request, $insight));

        return redirect()->route('admin.insights.edit', $insight)->with('success', 'Story updated.');
    }

    public function destroy(Insight $insight): RedirectResponse
    {
        $insight->delete();

        return redirect()->route('admin.insights.index')->with('success', 'Story deleted.');
    }

    /** @return array<string,mixed> */
    private function data(InsightRequest $request, ?Insight $insight = null): array
    {
        $data = $request->safe()->except('image', 'remove_image');

        if (! $request->hasFile('image') && $request->boolean('remove_image')) {
            // Empty string, not null: it tells InsightSeeder the admin removed the image on purpose.
            $this->imageUploadService->remove($insight?->image_path);
            $data['image_path'] = '';
        } else {
            $data['image_path'] = $this->imageUploadService->replace(
                $request->file('image'),
                $insight?->image_path,
                'insights'
            );
        }

        // Only one featured story at a time.
        if ($data['is_featured']) {
            Insight::query()
                ->when($insight, fn ($query) => $query->whereKeyNot($insight->id))
                ->update(['is_featured' => false]);
        }

        return $data;
    }
}
