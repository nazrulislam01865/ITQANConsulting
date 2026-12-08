<?php

namespace App\Services\Frontend;

use App\Mail\ContactInquiryReceived;
use App\Mail\Transport\E2aTransport;
use App\Models\ContactSubmission;
use App\Services\Integrations\ApiClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends the "new enquiry" email for a contact response and records the result
 * on the response itself (docs/API_STANDARD_EMAIL.md).
 *
 * A failed email is never lost: the response keeps status "failed" with the
 * reason and tracking ID, contact:retry-emails sends it again every 15 minutes
 * (up to MAX_ATTEMPTS tries), and an admin can press "Send email again".
 */
class ContactNotifier
{
    public const MAX_ATTEMPTS = 5;

    /** Automatic retries stop for responses older than this. */
    public const RETRY_HOURS = 48;

    public function send(ContactSubmission $submission): bool
    {
        $recipient = trim((string) config('itqan_contact.recipient_email', 'aminul@itqanconsulting.com'));

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Contact inquiry notification recipient is not a valid email address.', ['submission_id' => $submission->id]);
            $submission->forceFill([
                'email_status' => ContactSubmission::EMAIL_NOT_SENT,
                'email_error' => 'CONTACT_INQUIRY_RECIPIENT in .env is not a valid email address.',
                'email_last_tried_at' => now(),
            ])->save();

            return false;
        }

        E2aTransport::$lastCorrelationId = null;
        $attempts = (int) $submission->email_attempts + 1;

        try {
            Mail::to($recipient)->send(new ContactInquiryReceived($submission));
        } catch (Throwable $e) {
            $submission->forceFill([
                'email_status' => ContactSubmission::EMAIL_FAILED,
                'email_attempts' => $attempts,
                'email_error' => Str::limit(ApiClient::clean($e->getMessage()), 480),
                'email_correlation_id' => E2aTransport::$lastCorrelationId,
                'email_last_tried_at' => now(),
            ])->save();

            Log::error('Contact inquiry was saved but the notification email could not be sent; it will be tried again.', [
                'submission_id' => $submission->id,
                'attempt' => $attempts,
                'correlation_id' => E2aTransport::$lastCorrelationId,
                'error' => ApiClient::clean($e->getMessage()),
            ]);

            return false;
        }

        $submission->forceFill([
            'email_status' => ContactSubmission::EMAIL_SENT,
            'email_attempts' => $attempts,
            'email_error' => null,
            'email_correlation_id' => E2aTransport::$lastCorrelationId,
            'email_sent_at' => now(),
            'email_last_tried_at' => now(),
        ])->save();

        return true;
    }

    /** Sends again the emails that failed recently. Returns [sent, still failing]. */
    public function retryFailed(): array
    {
        $sent = 0;
        $failed = 0;

        ContactSubmission::query()
            ->where('email_status', ContactSubmission::EMAIL_FAILED)
            ->where('email_attempts', '<', self::MAX_ATTEMPTS)
            ->where('created_at', '>=', now()->subHours(self::RETRY_HOURS))
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->each(function (ContactSubmission $submission) use (&$sent, &$failed): void {
                $this->send($submission) ? $sent++ : $failed++;
            });

        return [$sent, $failed];
    }
}
