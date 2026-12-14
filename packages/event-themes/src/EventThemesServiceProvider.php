<?php

namespace Itqan\EventThemes;

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Itqan\EventThemes\Http\Middleware\NoStoreWhilePreviewing;

/**
 * Plugs event themes into a Laravel project. Everything about the project
 * comes from its config/event-themes.php: the page areas and their CSS
 * selectors, presets, the admin's address and access.
 *
 * In the project's page layout:
 *   <html ...@eventThemeAttributes>      the event's name and the bar flag on <html>
 *   @eventThemeHead                      in <head>, after the site's own stylesheets
 *   @eventThemeBar                       where the greeting bar goes
 *   @eventThemeBanner                    where the event banner goes (under the header)
 */
class EventThemesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/event-themes.php', 'event-themes');

        $this->app->singleton(Areas::class);
        // One per request: the event is looked up once per page.
        $this->app->scoped(ThemeResolver::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'event-themes');

        $this->publishes([__DIR__ . '/../config/event-themes.php' => config_path('event-themes.php')], 'event-themes-config');
        $this->publishes([__DIR__ . '/../resources/views' => resource_path('views/vendor/event-themes')], 'event-themes-views');
        $this->publishesMigrations([__DIR__ . '/../database/migrations' => database_path('migrations')], 'event-themes-migrations');

        $this->registerRoutes();

        Blade::directive('eventThemeAttributes', fn () => '<?php echo \\' . EventTheme::class . '::attributes(); ?>');
        Blade::directive('eventThemeHead', fn () => '<?php echo \\' . EventTheme::class . '::head(); ?>');
        Blade::directive('eventThemeBar', fn () => '<?php echo \\' . EventTheme::class . '::bar(); ?>');
        Blade::directive('eventThemeBanner', fn () => '<?php echo \\' . EventTheme::class . '::banner(); ?>');
        Blade::directive('eventThemeAmbient', fn () => '<?php echo \\' . EventTheme::class . '::ambient(); ?>');

        // A page shown with a preview is never kept by a browser or proxy cache.
        // Added through the HTTP kernel, which keeps the router's groups in step with its own.
        $kernel = $this->app->make(HttpKernel::class);

        if (method_exists($kernel, 'appendMiddlewareToGroup')) {
            $kernel->appendMiddlewareToGroup('web', NoStoreWhilePreviewing::class);
        } else {
            $this->app->make(Router::class)->pushMiddlewareToGroup('web', NoStoreWhilePreviewing::class);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                Console\LoadPresetsCommand::class,
                Console\StatusCommand::class,
            ]);
        }
    }

    private function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        // The site-wide motion stylesheet (before the event routes, so "motion" is not read as an event).
        Route::get(trim((string) config('event-themes.css_prefix', 'event-themes'), '/') . '/motion.css', [Http\Controllers\MotionController::class, 'css'])->name('event-themes.motion-css');

        // The festive effects script (served with a version in the address, so it can be kept for a year).
        Route::get(trim((string) config('event-themes.css_prefix', 'event-themes'), '/') . '/ambient.js', [Http\Controllers\AmbientController::class, 'js'])->name('event-themes.ambient-js');

        // The theme stylesheet: public, no session, cached by the browser (the address changes with every save).
        Route::get(trim((string) config('event-themes.css_prefix', 'event-themes'), '/') . '/{event}.css', Http\Controllers\ThemeCssController::class)
            ->whereNumber('event')
            ->name('event-themes.css');

        if (config('event-themes.admin.enabled', true)) {
            Route::middleware((array) config('event-themes.admin.middleware', ['web', 'auth']))
                ->prefix(trim((string) config('event-themes.admin.prefix', 'admin/event-themes'), '/'))
                ->name('event-themes.')
                ->group(__DIR__ . '/../routes/admin.php');
        }
    }
}
