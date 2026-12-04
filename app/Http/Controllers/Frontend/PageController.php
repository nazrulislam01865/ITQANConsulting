<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\LandingPageContentService;
use App\Services\Frontend\SiteLayoutService;
use Illuminate\Contracts\View\View;

/**
 * The public site is one long home page (plus Insights). The old separate
 * pages (/about, /services, /works, /catalog, /contact) redirect to its
 * sections from routes/web.php.
 */
class PageController extends Controller
{
    public function home(SiteLayoutService $layout, LandingPageContentService $landing): View
    {
        return view('frontend.home.index', array_merge($layout->data(), [
            'sections' => $landing->sections(),
        ]));
    }
}
