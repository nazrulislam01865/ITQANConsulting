<?php

namespace App\Console\Commands;

use App\Services\Frontend\ContactNotifier;
use Illuminate\Console\Command;

/** Sends again contact form emails that failed (runs every 15 minutes). */
class RetryContactEmailsCommand extends Command
{
    protected $signature = 'contact:retry-emails';

    protected $description = 'Send again the contact form notification emails that failed recently';

    public function handle(ContactNotifier $notifier): int
    {
        [$sent, $failed] = $notifier->retryFailed();

        $this->info("Sent: {$sent}. Still failing: {$failed}.");

        return self::SUCCESS;
    }
}
