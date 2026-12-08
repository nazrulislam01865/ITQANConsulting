<?php

namespace App\Console\Commands\Translation;

use App\Models\Translation;
use App\Models\TranslationMemory;
use App\Models\TranslationRequest;
use App\Models\TranslationSuggestion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Removes everything the demo translator made, so the real translator
 * starts clean. Real and hand-written translations are not touched.
 */
class ClearFakeCommand extends Command
{
    protected $signature = 'translation:clear-fake {--force : Do it without asking}';

    protected $description = 'Delete the demo ("fake") translations made while trying the workflow';

    public function handle(): int
    {
        $translations = Translation::query()->where('origin', 'fake');
        $suggestions = TranslationSuggestion::query()->where('origin', 'fake');
        $memory = TranslationMemory::query()->where('provider', 'fake');
        $requests = TranslationRequest::query()->where('result_origin', 'fake');

        $this->line('Demo items: ' . $translations->count() . ' published, ' . $suggestions->count() . ' suggestions, ' . $memory->count() . ' memory entries, ' . $requests->count() . ' finished jobs.');

        if (! $this->option('force') && ! $this->confirm('Delete them? Real and hand-written translations are kept.')) {
            $this->line('Nothing deleted.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($translations, $suggestions, $memory, $requests): void {
            $translations->get()->each(fn (Translation $t) => $t->delete()); // revisions go with them
            $suggestions->delete();
            $memory->delete();
            $requests->delete();
        });

        $this->info('Demo translations deleted. Run translation:backfill to queue the real ones.');

        return self::SUCCESS;
    }
}
