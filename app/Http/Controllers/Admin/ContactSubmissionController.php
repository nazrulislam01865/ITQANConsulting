<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Itqan\ApiGateway\Models\ApiIntegration;
use App\Models\ContactSubmission;
use App\Services\Frontend\ContactNotifier;
use App\Services\Frontend\RecaptchaVerifier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ContactSubmissionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(Schema::hasTable('contact_submissions'), 500, 'Please run migrations first.');

        // "Inbox" shows real messages; "Spam" shows what the spam filters kept apart.
        $showSpam = $request->query('view') === 'spam';

        return view('admin.contact-submissions.index', [
            'items' => ContactSubmission::query()
                ->when($showSpam, fn ($q) => $q->where('status', 'spam'), fn ($q) => $q->notSpam())
                ->latestFirst()->paginate(20)->withQueryString(),
            'showSpam' => $showSpam,
            'spamCount' => ContactSubmission::query()->where('status', 'spam')->count(),
            'totalCount' => ContactSubmission::query()->notSpam()->count(),
            'unreadCount' => ContactSubmission::query()->where('status', 'unread')->count(),
            'emailFailedCount' => Schema::hasColumn('contact_submissions', 'email_status')
                ? ContactSubmission::query()->notSpam()->where('email_status', ContactSubmission::EMAIL_FAILED)->count()
                : 0,
            // Health of the two outside APIs the contact form uses (ITQAN API standard).
            'services' => Schema::hasTable('api_integrations')
                ? collect([\App\Support\ApiKeys::RECAPTCHA, \App\Support\ApiKeys::EMAIL])->map(fn (string $key) => ApiIntegration::for($key))
                : collect(),
            'captchaOn' => (bool) config('itqan_contact.captcha.enabled'),
            'mailer' => (string) config('mail.default'),
        ]);
    }

    public function show(ContactSubmission $contactSubmission): View
    {
        if ($contactSubmission->isUnread()) {
            $contactSubmission->forceFill(['status' => 'read'])->save();
        }

        return view('admin.contact-submissions.show', [
            'submission' => $contactSubmission,
        ]);
    }

    /** The filters were wrong about this one (or it is spam they missed). */
    public function markSpam(ContactSubmission $contactSubmission): RedirectResponse
    {
        $contactSubmission->forceFill(['status' => 'spam', 'spam_reason' => 'Marked as spam by an admin.'])->save();

        return redirect()->route('admin.contact-submissions.index')->with('status', 'Moved to Spam. It is kept there until you delete it.');
    }

    /** Back to the inbox, and the notification email is sent now. */
    public function notSpam(ContactSubmission $contactSubmission, ContactNotifier $notifier): RedirectResponse
    {
        $contactSubmission->forceFill(['status' => 'unread', 'spam_reason' => null])->save();
        $sent = $notifier->send($contactSubmission);

        return redirect()->route('admin.contact-submissions.show', $contactSubmission)
            ->with('status', $sent ? 'Moved back to the inbox and the notification email was sent.' : 'Moved back to the inbox. The email could not be sent yet; the reason is shown below.');
    }

    /** Deletes everything in the Spam tab. */
    public function destroySpam(): RedirectResponse
    {
        $deleted = ContactSubmission::query()->where('status', 'spam')->delete();

        return redirect()->route('admin.contact-submissions.index', ['view' => 'spam'])
            ->with('status', $deleted . ' spam ' . ($deleted === 1 ? 'message' : 'messages') . ' deleted.');
    }

    /** Sends the notification email for one response again. */
    public function resendEmail(ContactSubmission $contactSubmission, ContactNotifier $notifier): RedirectResponse
    {
        $sent = $notifier->send($contactSubmission);

        return redirect()
            ->route('admin.contact-submissions.show', $contactSubmission)
            ->with('status', $sent ? 'The email was sent.' : 'The email could not be sent. The reason is shown below; it will be tried again automatically.');
    }

    /** Checks that Google reCAPTCHA answers and accepts the secret key. */
    public function testCaptcha(RecaptchaVerifier $verifier): RedirectResponse
    {
        $result = $verifier->testConnection();

        return redirect()
            ->route('admin.contact-submissions.index')
            ->with('status', ($result['ok'] ? 'Spam check test passed: ' : 'Spam check test failed: ').$result['message']);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'],
        ]);

        $deleted = ContactSubmission::query()->whereIn('id', $validated['ids'])->delete();

        return redirect()
            ->route('admin.contact-submissions.index')
            ->with('status', $deleted.' contact '.($deleted === 1 ? 'response' : 'responses').' deleted.');
    }

    public function destroy(ContactSubmission $contactSubmission): RedirectResponse
    {
        $contactSubmission->delete();

        return redirect()
            ->route('admin.contact-submissions.index')
            ->with('status', 'Contact response deleted.');
    }
}
