<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use App\Services\Frontend\SiteLayoutService;
use Illuminate\Contracts\View\View;

class InsightController extends Controller
{
    public function index(SiteLayoutService $layout): View
    {
        $insights = Insight::query()->published()->get();

        return view('frontend.insights.index', array_merge($layout->data(), [
            'featured' => $insights->firstWhere('is_featured', true) ?? $insights->first(),
            'insights' => $insights,
            'categories' => Insight::CATEGORIES,
        ]));
    }

    public function show(Insight $insight, SiteLayoutService $layout): View
    {
        abort_unless($insight->is_active, 404);

        return view('frontend.insights.show', array_merge($layout->data(), [
            'insight' => $insight,
        ]));
    }
}
