<?php

namespace Itqan\TranslationEngine\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Sets the engine up in a project: checks the PHP extensions and dependencies,
 * publishes the config, the page-text file and the layout stub, runs the
 * migrations, and prints what is left to do by hand (access and a menu link).
 */
class InstallCommand extends Command
{
    protected $signature = 'translation:install
        {--no-migrate : Do not run the migrations}
        {--layout : Also publish the plain layout to resources/views/vendor/translation-engine}
        {--force : Overwrite files that were already published}';

    protected $description = 'Set the translation engine up: check requirements, publish config, run migrations';

    public function handle(): int
    {
        $this->components->info('Checking requirements');
        $ok = true;

        foreach (['intl', 'mbstring'] as $extension) {
            $loaded = extension_loaded($extension);
            $ok = $ok && $loaded;
            $this->components->twoColumnDetail('PHP ' . $extension, $loaded ? '<fg=green>ok</>' : '<fg=red>missing</>');
        }

        $gateway = class_exists('Itqan\\ApiGateway\\ApiGatewayServiceProvider');
        $this->components->twoColumnDetail('itqan/api-gateway', $gateway ? '<fg=green>ok</>' : '<fg=yellow>not found</>');

        $users = $this->safely(fn () => Schema::hasTable('users'));
        $this->components->twoColumnDetail('users table (created_by / updated_by)', $users ? '<fg=green>ok</>' : '<fg=yellow>not found yet</>');

        $queue = (string) (config('translation.queue.connection') ?: config('queue.default'));
        $this->components->twoColumnDetail('Queue connection', $queue . ($queue === 'sync' ? ' (works without a worker)' : ' (needs a queue worker)'));

        if (! $ok) {
            $this->components->error('Install the missing PHP extensions first.');

            return self::FAILURE;
        }

        $this->components->info('Publishing files');
        $force = (bool) $this->option('force');
        $tags = ['translation-engine-config', 'translation-engine-ui-text'];

        if ($this->option('layout')) {
            $tags[] = 'translation-engine-layout';
        }

        foreach ($tags as $tag) {
            $this->callSilently('vendor:publish', ['--tag' => $tag, '--force' => $force]);
            $this->components->twoColumnDetail($tag, '<fg=green>done</>');
        }

        if (! $this->option('no-migrate')) {
            $this->components->info('Running migrations');
            $this->call('migrate', ['--force' => true]);
        }

        $prefix = trim((string) config('translation.admin.prefix', 'admin/translations'), '/');
        $this->components->info('Left to do by hand');
        $this->line('  1. Access: set translation.admin.middleware to your admin login, e.g.');
        $this->line("     ['web', 'auth', 'can:manage-translations'] and define that Gate/permission.");
        $this->line('  2. Menu link: <a href="{{ route(\'translation-engine.index\') }}">Translations</a>  (/' . $prefix . ')');
        $this->line("  3. Layout: set translation.admin.layout to your admin layout. It must @yield('title')");
        $this->line("     and @yield('content'), and print @stack('styles') and @stack('scripts').");
        $this->line("  4. Page text: set translation.page_text.config to 'ui_text' and use @ui / @uit.");
        $this->line("  5. Per-user language: set translation.locale.mode to 'user' and add the");
        $this->line("     'translation.user-locale' middleware to the web group.");
        $this->line('  6. Turn it on: TRANSLATION_ENABLED=true, then php artisan config:clear.');
        $this->line('  7. Whole-page translation (no wrapping): TRANSLATION_AUTO=true, then php artisan translation:scan.');

        return self::SUCCESS;
    }

    private function safely(callable $check): bool
    {
        try {
            return (bool) $check();
        } catch (\Throwable) {
            return false;
        }
    }
}
