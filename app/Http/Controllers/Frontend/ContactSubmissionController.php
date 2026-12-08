<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\ContactInquiryReceived;
use App\Models\ContactSubmission;
use App\Services\Frontend\RecaptchaVerifier;
use App\Support\SiteLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContactSubmissionController extends Controller
{
    public function store(Request $request, RecaptchaVerifier $captchaVerifier): RedirectResponse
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
            'status' => 'unread',
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 1000),
        ]);

        $recipient = trim((string) config('itqan_contact.recipient_email', 'aminul@itqanconsulting.com'));

        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Log::warning('Contact inquiry notification recipient is not a valid email address.', [
                'submission_id' => $submission->id,
                'recipient' => $recipient,
            ]);
        } else {
            try {
                Mail::to($recipient)->send(new ContactInquiryReceived($submission));
            } catch (Throwable $exception) {
                Log::error('Contact inquiry was saved but the notification email could not be sent.', [
                    'submission_id' => $submission->id,
                    'recipient' => $recipient,
                    'message' => $exception->getMessage(),
                ]);
            }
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

    /** The home page the form was sent from (English, Bangla or Chinese), so the visitor stays in their language. */
    private function formPage(): string
    {
        $path = trim((string) parse_url(url()->previous(), PHP_URL_PATH), '/');

        return array_key_exists($path, SiteLocale::SLUGS)
            ? route('home.localized', ['locale' => $path])
            : route('home');
    }
}
