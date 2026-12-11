<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\ContactSubmission;
use App\Services\Frontend\ContactNotifier;
use App\Services\Frontend\ContactSpamGuard;
use App\Services\Frontend\RecaptchaVerifier;
use App\Support\SiteLocale;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ContactSubmissionController extends Controller
{
    public function store(Request $request, RecaptchaVerifier $captchaVerifier, ContactNotifier $notifier, ContactSpamGuard $guard): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:160'],
                'company' => ['nullable', 'string', 'max:180'],
                'email' => ['required', 'email', 'max:190'],
                'phone' => ['nullable', 'string', 'max:80'],
                'need' => ['nullable', 'string', 'max:180'],
                'areas' => ['nullable', 'array', 'max:20'],
                'areas.*' => ['string', 'max:180'],
                'support_types' => ['nullable', 'array', 'max:20'],
                'support_types.*' => ['string', 'max:180'],
                'budget' => ['nullable', 'string', 'max:180'],
                'method' => ['nullable', 'string', 'max:120'],
                'message' => ['required', 'string', 'max:5000'],
                'g-recaptcha-response' => ['nullable', 'string', 'max:4096'],
            ]);
        } catch (ValidationException $exception) {
            // Show the errors next to the enquiry form, in the visitor's language:
            // keys of config/ui_text.php, turned into words by the form.
            return redirect()->to($this->formPage() . '#contact')
                ->withInput($request->except('g-recaptcha-response'))
                ->withErrors(self::errorKeys($exception->validator->failed()));
        }

        if (! $captchaVerifier->verify($request->input('g-recaptcha-response'), $request->ip())) {
            return redirect()->to($this->formPage() . '#contact')
                ->withInput($request->except('g-recaptcha-response'))
                ->withErrors(['captcha' => 'contact.error_captcha']);
        }

        // Besides the CAPTCHA (which paid solving services can pass): hidden trap
        // field, form timer, sender reputation, link tags, repeat senders.
        // Spam is kept, not emailed.
        $spamReason = ContactSpamGuard::enabled()
            ? $guard->inspect($validated, true, (string) $request->input(ContactSpamGuard::TRAP), $request->input(ContactSpamGuard::STARTED), null, $request->ip())
            : null;

        $submission = ContactSubmission::query()->create([
            'name' => $validated['name'],
            'company_name' => $validated['company'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'need' => $validated['need'] ?? ($validated['support_types'][0] ?? null),
            'areas' => array_values($validated['areas'] ?? []),
            'support_types' => array_values($validated['support_types'] ?? []),
            'budget_range' => $validated['budget'] ?? null,
            'preferred_contact_method' => $validated['method'] ?? null,
            'message' => $validated['message'],
            'status' => $spamReason ? 'spam' : 'unread',
            'spam_reason' => $spamReason,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);

        if ($spamReason) {
            Log::notice('Contact message kept as spam.', ['submission_id' => $submission->id, 'reason' => $spamReason, 'ip' => $request->ip()]);
        } else {
            // Saved first, so the enquiry is never lost. A failed email is kept on
            // the response and sent again later (ContactNotifier).
            $notifier->send($submission);
        }

        // Back to the enquiry form on the home page, where the thank-you message is shown.
        return redirect()->to($this->formPage() . '#contact')->with('status', 'contact.thanks');
    }

    /**
     * One message key per field that failed (config/ui_text.php, contact.error_*).
     *
     * @param array<string,array<string,mixed>> $failed field => failed rules
     * @return array<string,string>
     */
    public static function errorKeys(array $failed): array
    {
        $keys = [];

        foreach ($failed as $field => $rules) {
            $keys[$field] = match (true) {
                isset($rules['Max']) => 'contact.error_too_long',
                $field === 'name' => 'contact.error_name',
                $field === 'email' => 'contact.error_email',
                $field === 'message' => 'contact.error_message',
                default => 'contact.error_other',
            };
        }

        return $keys ?: ['form' => 'contact.error_other'];
    }

    /** The home page the form was sent from (English or another language), so the visitor stays in their language. */
    private function formPage(): string
    {
        $path = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

        return SiteLocale::isSlug($path)
            ? route('home.localized', ['locale' => $path])
            : route('home');
    }
}
