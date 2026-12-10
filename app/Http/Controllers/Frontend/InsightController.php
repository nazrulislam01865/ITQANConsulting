<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Insight;
use Itqan\TranslationEngine\Models\Language;
use App\Services\Frontend\SiteLayoutService;
use Itqan\TranslationEngine\TranslationResolver;
use App\Support\SiteLocale;
use Illuminate\Http\Response;

/**
 * Insights in English (/insights) and in the other languages (/bn/insights,
 * /zh-cn/insights). Translated stories show their published translation;
 * anything not translated yet stays in English. The story address keeps the
 * English slug in every language.
 */
class InsightController extends Controller
{
    public function index(SiteLayoutService $layout, TranslationResolver $translations): Response
    {
        app()->setLocale(SiteLocale::source());

        return $this->list($layout, $translations, null);
    }

    public function show(Insight $insight, SiteLayoutService $layout, TranslationResolver $translations): Response
    {
        app()->setLocale(SiteLocale::source());

        return $this->story($insight, $layout, $translations, null);
    }

    public function localizedIndex(string $locale, SiteLayoutService $layout, TranslationResolver $translations): Response
    {
        return $this->list($layout, $translations, SiteLocale::enter($locale));
    }

    public function localizedShow(string $locale, Insight $insight, SiteLayoutService $layout, TranslationResolver $translations): Response
    {
        return $this->story($insight, $layout, $translations, SiteLocale::enter($locale));
    }

    private function list(SiteLayoutService $layout, TranslationResolver $translations, ?Language $preview): Response
    {
        $insights = Insight::query()->published()->get()->each(fn (Insight $insight) => $translations->apply($insight));

        // The language menu points to this list in each language.
        app()->instance('site.page_url', fn (string $code) => SiteLocale::insightsUrl($code));

        return $this->respond(view('frontend.insights.index', array_merge($layout->data(), [
            'featured' => $insights->firstWhere('is_featured', true) ?? $insights->first(),
            'insights' => $insights,
            'categories' => Insight::CATEGORIES,
            'languagePreview' => $preview,
        ])), $preview);
    }

    private function story(Insight $insight, SiteLayoutService $layout, TranslationResolver $translations, ?Language $preview): Response
    {
        abort_unless($insight->is_active, 404);

        $translations->apply($insight);

        // The language menu points to this story in each language.
        app()->instance('site.page_url', fn (string $code) => SiteLocale::insightUrl($insight, $code));

        return $this->respond(view('frontend.insights.show', array_merge($layout->data(), [
            'insight' => $insight,
            'languagePreview' => $preview,
        ])), $preview);
    }

    /** A preview is for the signed-in admin only: never kept by a browser or proxy cache. */
    private function respond(\Illuminate\Contracts\View\View $view, ?Language $preview): Response
    {
        $response = response($view);

        return $preview ? $response->header('Cache-Control', 'private, no-store') : $response;
    }
}
