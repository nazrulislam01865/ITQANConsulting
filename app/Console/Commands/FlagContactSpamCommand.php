<?php

namespace App\Console\Commands;

use App\Models\ContactSubmission;
use App\Services\Frontend\ContactSpamGuard;
use Illuminate\Console\Command;

/**
 * Cleans up the inbox: checks the words of messages already saved with the same
 * rules the form uses now (link tags, HTML, links in the name field, throw-away
 * email addresses, senders on the StopForumSpam list) and moves the spam to
 * the Spam tab. Nothing is deleted.
 */
class FlagContactSpamCommand extends Command
{
    protected $signature = 'contact:flag-spam {--dry-run : Only list what would move to Spam; change nothing}';

    protected $description = 'Move contact messages that look like spam to the Spam tab (nothing is deleted)';

    public function handle(ContactSpamGuard $guard): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $found = 0;

        ContactSubmission::query()->where('status', '!=', 'spam')->orderBy('id')->each(function (ContactSubmission $submission) use ($guard, $dryRun, &$found): void {
            $reason = $guard->inspect([
                'name' => $submission->name,
                'company' => $submission->company_name,
                'phone' => $submission->phone,
                'need' => $submission->need,
                'email' => $submission->email,
                'message' => $submission->message,
            ], false, null, null, $submission->id, $submission->ip_address);

            if ($reason === null) {
                return;
            }

            $found++;
            $this->line(sprintf('#%d %s <%s>: %s', $submission->id, $submission->name, $submission->email, $reason));

            if (! $dryRun) {
                $submission->forceFill(['status' => 'spam', 'spam_reason' => $reason])->save();
            }
        });

        $this->info($dryRun
            ? $found . ' message(s) would move to Spam. Nothing was changed.'
            : $found . ' message(s) moved to Spam. Open Admin > Contact messages > Spam to check them.');

        return self::SUCCESS;
    }
}
