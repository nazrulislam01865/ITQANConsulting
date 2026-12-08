<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\LandingPageContentService;
use App\Services\Frontend\SiteLayoutService;
use App\Support\SiteLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The public site is one long home page (plus Insights). The old separate
 * pages (/about, /services, /works, /catalog, /contact) redirect to its
 * sections from routes/web.php.
 */
class PageController extends Controller
{
    public function home(SiteLayoutService $layout, LandingPageContentService $landing): View
    {
        app()->setLocale(SiteLocale::source());

        return view('frontend.home.index', array_merge($layout->data(), [
            'sections' => $landing->sections(),
        ]));
    }

    /**
     * The home page in Bangla (/bn) or Chinese (/zh-cn). Until a language is
     * switched to "Shown on the website" in Admin > Translations, only a
     * signed-in admin can open it, as a preview; visitors get "not found".
     */
    public function localizedHome(Request $request, string $locale, SiteLayoutService $layout, LandingPageContentService $landing): Response
    {
        $preview = SiteLocale::enter($locale);

        $response = response()->view('frontend.home.index', array_merge($layout->data(), [
            'sections' => $landing->sections(),
            'languagePreview' => $preview,
        ]));

        // A preview is for the signed-in admin only: never kept by a browser or proxy cache.
        return $preview ? $response->header('Cache-Control', 'private, no-store') : $response;
    }
}
