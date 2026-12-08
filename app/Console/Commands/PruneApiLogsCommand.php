<?php

namespace App\Console\Commands;

use App\Models\ApiCallLog;
use App\Services\Integrations\TranslatorStatus;
use Illuminate\Console\Command;

/**
 * Deletes old API call log rows (API standard item 44: keep data only as
 * long as needed). Runs daily from routes/console.php.
 */
class PruneApiLogsCommand extends Command
{
    protected $signature = 'api:prune-logs {--days= : Keep this many days (default from config/integrations.php)}';

    protected $description = 'Delete API call log rows older than the kept period';

    public function handle(): int
    {
        if (! TranslatorStatus::ready()) {
            return self::SUCCESS;
        }

        $days = max(7, (int) ($this->option('days') ?? config('integrations.defaults.log_days', 90)));
        $deleted = ApiCallLog::query()->where('created_at', '<', now()->subDays($days))->delete();

        $this->info($deleted . ' API log rows older than ' . $days . ' days deleted.');

        return self::SUCCESS;
    }
}
