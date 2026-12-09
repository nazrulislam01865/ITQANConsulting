<?php

namespace App\Providers;

use App\Mail\Transport\E2aTransport;
use App\Models\FooterMenuItem;
use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\NavigationMenuItem;
use App\Models\SiteSetting;
use App\Observers\TranslatableContentObserver;
use App\Services\Admin\AdminNavigationService;
use App\Services\Frontend\ItqanFrontendContentService;
use App\Services\Frontend\SiteLayoutService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One per request: the translations of a page are read in one query.
        $this->app->scoped(\App\Services\Translation\TranslationResolver::class);
        // One per request: the English changed while saving, for the "what happened to the translations" note.
        $this->app->scoped(\App\Services\Translation\TranslationChangeLog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // @ui('contact.name'): fixed page wording in the page's language (config/ui_text.php), escaped.
        \Illuminate\Support\Facades\Blade::directive('ui', fn (string $key) => '<?php echo e(app(\App\Services\Translation\TranslationResolver::class)->pageText(' . $key . ')); ?>');

        Mail::extend('e2a', static function (array $config): E2aTransport {
            return new E2aTransport(
                (string) ($config['api_key'] ?? ''),
                (string) ($config['sender'] ?? ''),
                (string) ($config['api_url'] ?? 'https://api.e2a.dev/v1'),
                (int) ($config['timeout'] ?? 20),
            );
        });

        $this->configureRateLimiting();

        // Translator choices made in the admin win over .env. A long-running queue
        // worker re-reads them before each job, so a change applies without a restart.
        \App\Services\Translation\TranslatorSettings::apply();
        \Illuminate\Support\Facades\Queue::before(static fn () => \App\Services\Translation\TranslatorSettings::apply());

        // English edits are tracked for translation (config/translation.php).
        foreach ([HomeSection::class, HomeSectionItem::class, NavigationMenuItem::class, FooterMenuItem::class, SiteSetting::class, \App\Models\Insight::class] as $model) {
            $model::observe(TranslatableContentObserver::class);
        }

        View::composer('admin.partials.sidebar', function ($view): void {
            $service = app(AdminNavigationService::class);
            $view->with('adminHomeSections', $service->homeSections());
            $view->with('adminUnreadMessages', $service->unreadMessages());
            $view->with('adminPendingTranslations', $service->pendingTranslations());
        });

        // Pages that use the site layout without a controller (the error pages)
        // still get the header, footer and brand. If the database cannot be read,
        // the defaults in config/itqan.php are used instead.
        View::composer('frontend.layouts.site', function ($view): void {
            if (array_key_exists('site', $view->getData())) {
                return;
            }

            try {
                $data = app(SiteLayoutService::class)->data();
            } catch (Throwable) {
                $data = (new SiteLayoutService(new class extends ItqanFrontendContentService {
                    public function content(): array
                    {
                        return config('itqan');
                    }
                }))->data();
            }

            $view->with($data);
        });

        View::composer('admin.*', function ($view): void {
            $view->with('adminSite', $this->adminSiteData());
        });
    }


    private function configureRateLimiting(): void
    {
        RateLimiter::for('contact-form', function (Request $request) {
            $tooMany = function () {
                // Back to the enquiry form on the home page, where the error is shown.
                return redirect()->to(route('home') . '#contact')
                    ->withInput()
                    ->withErrors(['message' => 'Too many contact messages. Please wait a few minutes and try again.']);
            };

            // A short burst, and a stricter limit over a day: one visitor rarely needs more.
            return [
                Limit::perMinutes(5, 5)->by('contact-form:'.$request->ip())->response($tooMany),
                Limit::perDay(10)->by('contact-form-day:'.$request->ip())->response($tooMany),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $email = mb_strtolower((string) $request->input('email'));
            $key = 'admin-login:'.$email.'|'.$request->ip();

            return Limit::perMinutes(
                    max(1, (int) config('itqan_security.admin_login_decay_minutes', 1)),
                    max(1, (int) config('itqan_security.admin_login_max_attempts', 5))
                )->by($key)
                ->response(function () {
                    return back()
                        ->withInput(request()->except('password'))
                        ->withErrors(['email' => 'Too many login attempts. Please wait a minute and try again.']);
                });
        });
    }

    /** @return array<string, string|null> */
    private function adminSiteData(): array
    {
        $site = config('itqan.site', []);

        $data = [
            'name' => $site['name'] ?? 'ITQAN Consulting',
            'tagline' => $site['tagline'] ?? 'Sincere Services. Lasting Results.',
            'logo_url' => $site['logo_url'] ?? null,
        ];

        try {
            if (Schema::hasTable('site_settings') && ($settings = SiteSetting::current())) {
                $data['name'] = $settings->site_name ?: $data['name'];
                $data['tagline'] = $settings->tagline ?: $data['tagline'];
                $data['logo_url'] = $settings->logoUrl();
            }
        } catch (Throwable) {
            // Keep admin login/sidebar usable before database setup is complete.
        }

        return $data;
    }
}
