<?php

namespace App\Console\Commands\Translation;

use App\Services\Translation\Providers\OpenAiTranslationProvider;
use Illuminate\Console\Command;

/**
 * Checks the OpenAI key and model without translating anything and without
 * cost (API standard item 26). Same as "Test connection" in the admin.
 */
class TestConnectionCommand extends Command
{
    protected $signature = 'translation:test-connection';

    protected $description = 'Check the translator API key and model (free, translates nothing)';

    public function handle(OpenAiTranslationProvider $provider): int
    {
        if ((string) config('translation.api.key') === '') {
            $this->error('TRANSLATION_API_KEY is empty in .env. Add it, then run: php artisan config:clear');

            return self::FAILURE;
        }

        $result = $provider->testConnection();

        if ($result['ok']) {
            $this->info($result['message']);
        } else {
            $this->error($result['message']);
        }

        if ($result['correlation_id']) {
            $this->line('Tracking ID: ' . $result['correlation_id']);
        }

        if ($result['ok'] && config('translation.driver') !== 'openai') {
            $this->warn('The key works, but the site still uses the demo translator. Set TRANSLATION_DRIVER=openai in .env to use it.');
        }

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
