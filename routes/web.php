<?php

use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FooterMenuController;
use App\Http\Controllers\Admin\HeaderMenuController;
use App\Http\Controllers\Admin\HomePageController;
use App\Http\Controllers\Admin\MapAdminController;
use App\Http\Controllers\Admin\HomeSectionItemController;
use App\Http\Controllers\Admin\InsightController as AdminInsightController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SocialLinkController;
use App\Http\Controllers\Admin\TranslationController;
use App\Http\Controllers\Admin\TranslationGlossaryController;
use App\Http\Controllers\Admin\TranslatorApiController;
use App\Http\Controllers\Admin\ContactSubmissionController as AdminContactSubmissionController;
use App\Http\Controllers\Frontend\InsightController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ContactSubmissionController as FrontendContactSubmissionController;
use App\Http\Controllers\External\ItqanGuestMapController;
use App\Http\Controllers\PublicStorageController;
use App\Http\Middleware\EnsureAdminAuthenticated;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
// The home page in Bangla (/bn) and Chinese (/zh-cn), from Admin > Translations.
Route::get('/{locale}', [PageController::class, 'localizedHome'])->where('locale', 'bn|zh-cn')->name('home.localized');
Route::get('/insights', [InsightController::class, 'index'])->name('insights.index');
Route::get('/insights/{insight}', [InsightController::class, 'show'])->name('insights.show');
// Insights in Bangla and Chinese (same preview rule as the home page).
Route::get('/{locale}/insights', [InsightController::class, 'localizedIndex'])->where('locale', 'bn|zh-cn')->name('insights.localized.index');
Route::get('/{locale}/insights/{insight}', [InsightController::class, 'localizedShow'])->where('locale', 'bn|zh-cn')->name('insights.localized.show');

// The old separate pages are now sections of the one-page home. Their addresses
// (bookmarks, search results, old links) move permanently to the matching section.
// The route names stay so any saved menu link or setting that names them still works.
Route::permanentRedirect('/about', '/#about')->name('about');
Route::permanentRedirect('/services', '/#services')->name('services');
Route::permanentRedirect('/works', '/#work')->name('works');
Route::permanentRedirect('/catalog', '/#products')->name('catalog');
Route::permanentRedirect('/catalog/download', '/#about')->name('catalog.download');
Route::permanentRedirect('/contact', '/#contact')->name('contact');
Route::post('/contact', [FrontendContactSubmissionController::class, 'store'])->middleware('throttle:contact-form')->name('contact.submit');
Route::get('/storage/{path}', [PublicStorageController::class, 'show'])->where('path', '.*')->name('storage.public');

Route::prefix('external-guest-map')->name('external-guest-map.')->group(function (): void {
    Route::get('/', [ItqanGuestMapController::class, 'index'])->name('index');
    Route::get('/api/data', [ItqanGuestMapController::class, 'data'])->name('api.data');
    Route::get('/api/route', [ItqanGuestMapController::class, 'route'])->name('api.route');
});

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminLoginController::class, 'show'])->name('login');
    Route::post('/login', [AdminLoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
    Route::get('/session-expired', [AdminLoginController::class, 'expired'])->name('session-expired');

    Route::middleware([EnsureAdminAuthenticated::class, \App\Http\Middleware\ReportTranslationChanges::class])->group(function (): void {
        Route::post('/logout', [AdminLoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');


        Route::prefix('map')->name('map.')->group(function (): void {
            Route::get('/', [MapAdminController::class, 'dashboard'])->name('dashboard');
            Route::post('/reset-seed', [MapAdminController::class, 'resetSeed'])->name('reset-seed');
            Route::get('/settings', [MapAdminController::class, 'settings'])->name('settings');
            Route::put('/settings', [MapAdminController::class, 'updateSettings'])->name('settings.update');
            Route::get('/places', [MapAdminController::class, 'places'])->name('places');
            Route::post('/places', [MapAdminController::class, 'storePlace'])->name('places.store');
            Route::put('/places/{place}', [MapAdminController::class, 'updatePlace'])->name('places.update');
            Route::get('/nodes', [MapAdminController::class, 'nodes'])->name('nodes');
            Route::post('/nodes', [MapAdminController::class, 'storeNode'])->name('nodes.store');
            Route::put('/nodes/{node}', [MapAdminController::class, 'updateNode'])->name('nodes.update');
            Route::get('/edges', [MapAdminController::class, 'edges'])->name('edges');
            Route::post('/edges', [MapAdminController::class, 'storeEdge'])->name('edges.store');
            Route::put('/edges/{edge}', [MapAdminController::class, 'updateEdge'])->name('edges.update');
            Route::get('/preview', [MapAdminController::class, 'preview'])->name('preview');
        });


        Route::get('/site-settings', [SiteSettingController::class, 'edit'])->name('site-settings.edit');
        Route::put('/site-settings', [SiteSettingController::class, 'update'])->name('site-settings.update');

        Route::get('/header-menu', [HeaderMenuController::class, 'index'])->name('header-menu.index');
        Route::post('/header-menu', [HeaderMenuController::class, 'store'])->name('header-menu.store');
        Route::put('/header-menu/{menuItem}', [HeaderMenuController::class, 'update'])->name('header-menu.update');
        Route::delete('/header-menu/{menuItem}', [HeaderMenuController::class, 'destroy'])->name('header-menu.destroy');

        Route::get('/footer-menu', [FooterMenuController::class, 'index'])->name('footer-menu.index');
        Route::post('/footer-menu', [FooterMenuController::class, 'store'])->name('footer-menu.store');
        Route::put('/footer-menu/{menuItem}', [FooterMenuController::class, 'update'])->name('footer-menu.update');
        Route::delete('/footer-menu/{menuItem}', [FooterMenuController::class, 'destroy'])->name('footer-menu.destroy');

        Route::get('/contact-responses', [AdminContactSubmissionController::class, 'index'])->name('contact-submissions.index');
        Route::delete('/contact-responses-spam', [AdminContactSubmissionController::class, 'destroySpam'])->name('contact-submissions.destroy-spam');
        Route::post('/contact-responses/{contactSubmission}/spam', [AdminContactSubmissionController::class, 'markSpam'])->name('contact-submissions.spam');
        Route::post('/contact-responses/{contactSubmission}/not-spam', [AdminContactSubmissionController::class, 'notSpam'])->middleware('throttle:10,1')->name('contact-submissions.not-spam');
        Route::delete('/contact-responses/bulk', [AdminContactSubmissionController::class, 'bulkDestroy'])->name('contact-submissions.bulk-destroy');
        Route::post('/contact-responses/test-captcha', [AdminContactSubmissionController::class, 'testCaptcha'])->middleware('throttle:10,1')->name('contact-submissions.test-captcha');
        Route::post('/contact-responses/{contactSubmission}/resend-email', [AdminContactSubmissionController::class, 'resendEmail'])->middleware('throttle:10,1')->name('contact-submissions.resend-email');
        Route::get('/contact-responses/{contactSubmission}',[AdminContactSubmissionController::class, 'show'])->name('contact-submissions.show');
        Route::delete('/contact-responses/{contactSubmission}', [AdminContactSubmissionController::class, 'destroy'])->name('contact-submissions.destroy');

        Route::resource('insights', AdminInsightController::class)->except('show');

        Route::get('/social-links', [SocialLinkController::class, 'index'])->name('social-links.index');
        Route::post('/social-links', [SocialLinkController::class, 'store'])->name('social-links.store');
        Route::put('/social-links/{socialLink}', [SocialLinkController::class, 'update'])->name('social-links.update');
        Route::delete('/social-links/{socialLink}', [SocialLinkController::class, 'destroy'])->name('social-links.destroy');

        Route::prefix('translations')->name('translations.')->group(function (): void {
            Route::get('/', [TranslationController::class, 'index'])->name('index');
            Route::put('/languages/{language}', [TranslationController::class, 'updateLanguage'])->name('languages.update');
            Route::get('/all', [TranslationController::class, 'list'])->name('list');
            Route::get('/progress', [TranslationController::class, 'progress'])->middleware('throttle:90,1')->name('progress');
            Route::get('/review', [TranslationController::class, 'review'])->name('review');
            Route::get('/memory', [TranslationController::class, 'memory'])->name('memory');
            Route::patch('/memory/{memory}', [TranslationController::class, 'toggleMemory'])->name('memory.toggle');
            Route::get('/glossary', [TranslationGlossaryController::class, 'index'])->name('glossary');
            Route::post('/glossary', [TranslationGlossaryController::class, 'store'])->name('glossary.store');
            Route::delete('/glossary/{term}', [TranslationGlossaryController::class, 'destroy'])->name('glossary.destroy');
            Route::post('/glossary/{term}/again', [TranslationGlossaryController::class, 'retranslate'])->middleware('throttle:10,1')->name('glossary.retranslate');
            Route::get('/fields/{source}', [TranslationController::class, 'show'])->name('show');
            Route::put('/fields/{source}/{locale}', [TranslationController::class, 'update'])->name('update');
            Route::post('/fields/{source}/{locale}/fresh', [TranslationController::class, 'regenerate'])->name('regenerate');
            Route::post('/suggestions/{suggestion}', [TranslationController::class, 'decide'])->name('decide');
            Route::post('/revisions/{revision}/restore', [TranslationController::class, 'restore'])->name('restore');
            Route::post('/work/{translationRequest}/retry', [TranslationController::class, 'retry'])->name('retry');
            Route::post('/work/retry-failed', [TranslatorApiController::class, 'retryFailed'])->name('retry-failed');
            Route::get('/translator', [TranslatorApiController::class, 'show'])->name('translator');
            Route::put('/translator', [TranslatorApiController::class, 'update'])->name('translator.update');
            Route::put('/translator/connection', [TranslatorApiController::class, 'connection'])->middleware('throttle:20,1')->name('translator.connection');
            Route::post('/translator/switch', [TranslatorApiController::class, 'toggle'])->name('translator.toggle');
            Route::post('/translator/resume', [TranslatorApiController::class, 'resume'])->name('translator.resume');
            Route::post('/translator/test', [TranslatorApiController::class, 'test'])->middleware('throttle:6,1')->name('translator.test');
        });

        Route::get('/home', [HomePageController::class, 'index'])->name('home.index');
        Route::get('/home/{section}/edit', [HomePageController::class, 'edit'])->name('home.sections.edit');
        Route::put('/home/{section}', [HomePageController::class, 'update'])->name('home.sections.update');
        Route::post('/home/{section}/items', [HomeSectionItemController::class, 'store'])->name('home.items.store');
        Route::patch('/home/{section}/items/order', [HomeSectionItemController::class, 'reorder'])->name('home.items.reorder');
        Route::put('/home-items/{item}', [HomeSectionItemController::class, 'update'])->name('home.items.update');
        Route::delete('/home-items/{item}', [HomeSectionItemController::class, 'destroy'])->name('home.items.destroy');
    });
});

/*
|--------------------------------------------------------------------------
| Md Aminul Islam portfolio (isolated module)
|--------------------------------------------------------------------------
|
| The portfolio keeps its own controllers, views, assets, authentication
| guard, uploads and database connection while sharing this web server.
|
*/
Route::prefix('starpmaminul')->name('starpmaminul.')->group(function (): void {
    Route::get('/', [\App\Http\Controllers\StarPmAminul\PortfolioController::class, 'index'])->name('portfolio');
    Route::get('/resume/download', [\App\Http\Controllers\StarPmAminul\MediaController::class, 'downloadResume'])
        ->name('resume.download');
    Route::get('/media/{path}', [\App\Http\Controllers\StarPmAminul\MediaController::class, 'show'])
        ->where('path', '.*')
        ->name('media');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/login', [\App\Http\Controllers\StarPmAminul\Admin\AuthController::class, 'create'])->name('login');
        Route::post('/login', [\App\Http\Controllers\StarPmAminul\Admin\AuthController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('login.store');

        Route::middleware(\App\Http\Middleware\EnsureStarPmAminulAuthenticated::class)->group(function (): void {
            Route::get('/', [\App\Http\Controllers\StarPmAminul\Admin\DashboardController::class, 'index'])->name('dashboard');
            Route::get('/dashboard', [\App\Http\Controllers\StarPmAminul\Admin\DashboardController::class, 'index'])->name('dashboard.page');
            Route::get('/sections/{sectionKey}/edit', [\App\Http\Controllers\StarPmAminul\Admin\SectionController::class, 'edit'])->name('sections.edit');
            Route::put('/sections/{sectionKey}', [\App\Http\Controllers\StarPmAminul\Admin\SectionController::class, 'update'])->name('sections.update');
            Route::post('/logout', [\App\Http\Controllers\StarPmAminul\Admin\AuthController::class, 'destroy'])->name('logout');
        });
    });
});
