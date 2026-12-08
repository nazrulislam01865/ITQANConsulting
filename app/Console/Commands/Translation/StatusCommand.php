<?php

namespace App\Console\Commands\Translation;

use App\Services\Translation\TranslationManager;
use App\Services\Translation\TranslationOverview;
use Illuminate\Console\Command;

class StatusCommand extends Command
{
    protected $signature = 'translation:status';

    protected $description = 'Show how much of the site is translated, waiting for review, queued or failed';

    public function handle(TranslationOverview $overview, TranslationManager $manager): int
    {
        $this->line('Translation: ' . ($manager->enabled() ? 'on' : 'off') . ' · translator: ' . config('translation.driver'));

        $this->table(
            ['Language', 'Fields', 'Up to date', 'Outdated', 'Missing', 'Waiting review', 'Queued', 'Failed', 'Reused'],
            array_map(fn ($r) => [
                $r['language']->name . ' (' . $r['language']->code . ')',
                $r['total'], $r['current'], $r['outdated'], $r['missing'], $r['pending'], $r['queued'], $r['failed'], $r['reused'],
            ], $overview->perLanguage())
        );

        $memory = $overview->memory();
        $this->line('Memory: ' . $memory['entries'] . ' saved translations (' . $memory['demo'] . ' demo), reused ' . $memory['hits'] . ' times.');

        return self::SUCCESS;
    }
}
