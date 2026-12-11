<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InsightRequest;
use App\Models\Insight;
use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class InsightController extends Controller
{
    public function __construct(private readonly ImageUploadService $imageUploadService)
    {
    }

    private const PER_PAGE = 20;

    public function index(): View
    {
        return view('admin.insights.index', [
            'insights' => $this->listQuery()->paginate(self::PER_PAGE),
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

        return $this->backToStory($insight, 'Story added.');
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

        return $this->backToStory($insight, 'Story saved.');
    }

    public function destroy(Insight $insight): RedirectResponse
    {
        $insight->delete();

        // Back to the same page of the list it was deleted from.
        $list = route('admin.insights.index');
        $previous = url()->previous();
        $back = $previous === $list || str_starts_with($previous, $list . '?') ? $previous : $list;

        return redirect()->to($back . '#stories')->with('list_success', 'Story deleted.');
    }

    /** @return array<string,mixed> */
    private function data(InsightRequest $request, ?Insight $insight = null): array
    {
        $data = $request->safe()->except('image', 'remove_image', 'banner_image', 'remove_banner_image');

        if (! $request->hasFile('image') && $request->boolean('remove_image')) {
            // Removes the picture (an upload or the one shipped with the site); the story then shows the placeholder.
            $data['image_path'] = $this->imageUploadService->remove($insight?->image_path);
            $data['default_image_path'] = null;
        } else {
            $data['image_path'] = $this->imageUploadService->replace(
                $request->file('image'),
                $insight?->image_path,
                'insights'
            );
        }

        // The banner is optional: removing it makes the story page use the card image again.
        if (! $request->hasFile('banner_image') && $request->boolean('remove_banner_image')) {
            $data['banner_image_path'] = $this->imageUploadService->remove($insight?->banner_image_path);
        } else {
            $data['banner_image_path'] = $this->imageUploadService->replace(
                $request->file('banner_image'),
                $insight?->banner_image_path,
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
    private function listQuery(): Builder
    {
        return Insight::query()->orderByDesc('published_on')->orderByDesc('id');
    }

    /** Back to the stories list, on the page that holds the story, at its row, highlighted. */
    private function backToStory(Insight $insight, string $message): RedirectResponse
    {
        $position = $this->listQuery()->pluck('id')->search($insight->id);
        $page = $position === false ? 1 : intdiv((int) $position, self::PER_PAGE) + 1;

        return redirect()
            ->to(route('admin.insights.index', $page > 1 ? ['page' => $page] : []) . '#story-' . $insight->id)
            ->with('list_success', $message)
            ->with('highlight_item', $insight->id);
    }
}
