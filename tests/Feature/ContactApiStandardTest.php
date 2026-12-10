<?php

namespace Tests\Feature;

use Itqan\ApiGateway\Models\ApiCallLog;
use Itqan\ApiGateway\Models\ApiIntegration;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Services\Frontend\RecaptchaVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Google reCAPTCHA and the e2a email API under the ITQAN API standard. */
class ContactApiStandardTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY = 'https://www.google.com/recaptcha/api/siteverify';
    private const E2A = 'https://api.e2a.dev/v1/agents/*';

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();

        config([
            'itqan_contact.recipient_email' => 'aminul@itqanconsulting.com',
            'itqan_contact.captcha.enabled' => true,
            'itqan_contact.captcha.site_key' => 'test-site-key',
            'itqan_contact.captcha.secret_key' => 'test-secret-key',
            'itqan_contact.captcha.verify_url' => self::VERIFY,
            'itqan_contact.captcha.expected_hostname' => null,
            'mail.default' => 'e2a',
            'mail.mailers.e2a.api_key' => 'test-e2a-key',
            'mail.mailers.e2a.sender' => 'agent@agents.e2a.dev',
            'mail.mailers.e2a.api_url' => 'https://api.e2a.dev/v1',
        ]);
    }

    public function test_the_spam_check_goes_through_the_api_client_and_is_logged(): void
    {
        Http::fake([
            self::VERIFY => Http::response(['success' => true, 'hostname' => 'localhost']),
            self::E2A => Http::response(['status' => 'accepted']),
        ]);

        $this->post(route('contact.submit'), $this->payload())->assertSessionHas('status');

        Http::assertSent(fn (Request $r) => $r->url() === self::VERIFY
            && $r['secret'] === 'test-secret-key'
            && $r['response'] === 'token-123'
            && ! $r->hasHeader('Authorization')
            && $r->hasHeader('X-Client-Request-Id'));

        $log = ApiCallLog::query()->where('integration_key', \App\Support\ApiKeys::RECAPTCHA)->sole();
        $this->assertSame('success', $log->outcome);
        $this->assertNotEmpty($log->correlation_id);
        $this->assertStringNotContainsString('test-secret-key', json_encode($log->toArray()));
    }

    public function test_google_down_means_one_quick_retry_then_the_form_is_refused(): void
    {
        Http::fake([self::VERIFY => Http::response('down', 503)]);

        $this->assertFalse(app(RecaptchaVerifier::class)->verify('token-123'));

        Http::assertSentCount(2);
        $this->assertSame(['retrying', 'failed'], ApiCallLog::query()->orderBy('id')->pluck('outcome')->all());
        $this->assertSame(1, ApiIntegration::for(\App\Support\ApiKeys::RECAPTCHA)->consecutive_failures);
    }

    public function test_a_wrong_secret_key_is_reported_as_a_setup_problem(): void
    {
        Http::fake([self::VERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-secret']])]);

        $this->assertFalse(app(RecaptchaVerifier::class)->verify('token-123'));

        $log = ApiCallLog::query()->sole();
        $this->assertSame('auth', $log->error_category);
        $this->assertNotNull(ApiIntegration::for(\App\Support\ApiKeys::RECAPTCHA)->last_error);
    }

    public function test_a_failed_email_is_kept_and_sent_again_later(): void
    {
        Http::fake([
            self::VERIFY => Http::response(['success' => true]),
            self::E2A => Http::sequence()
                ->push('busy', 503)->push('busy', 503)->push('busy', 503)
                ->push(['status' => 'accepted']),
        ]);

        // The visitor still gets the thank-you message; the enquiry is saved.
        $this->post(route('contact.submit'), $this->payload())->assertSessionHas('status', 'contact.thanks');

        $submission = ContactSubmission::query()->sole();
        $this->assertSame(ContactSubmission::EMAIL_FAILED, $submission->email_status);
        $this->assertSame(1, $submission->email_attempts);
        $this->assertNotNull($submission->email_correlation_id);
        $this->assertStringNotContainsString('test-e2a-key', (string) $submission->email_error);
        $this->assertSame(3, ApiCallLog::query()->where('integration_key', \App\Support\ApiKeys::EMAIL)->count(), 'first try and two retries');

        $this->artisan('contact:retry-emails')->expectsOutputToContain('Sent: 1')->assertSuccessful();

        $submission->refresh();
        $this->assertSame(ContactSubmission::EMAIL_SENT, $submission->email_status);
        $this->assertSame(2, $submission->email_attempts);
        $this->assertNull($submission->email_error);
        Http::assertSent(fn (Request $r) => str_starts_with($r->url(), 'https://api.e2a.dev/') && $r->hasHeader('Authorization', 'Bearer test-e2a-key'));
    }

    public function test_the_email_key_is_only_sent_to_the_e2a_host(): void
    {
        config(['mail.mailers.e2a.api_url' => 'https://evil.example.com/v1']);
        Http::fake([self::VERIFY => Http::response(['success' => true])]);

        $this->post(route('contact.submit'), $this->payload())->assertSessionHas('status');

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example.com'));
        $this->assertSame(ContactSubmission::EMAIL_FAILED, ContactSubmission::query()->sole()->email_status);
    }

    public function test_admins_see_the_services_and_can_resend_and_test(): void
    {
        Http::fake([
            self::VERIFY => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']]),
            self::E2A => Http::response(['status' => 'accepted']),
        ]);
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $submission = ContactSubmission::query()->create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hello', 'status' => 'unread']);
        $submission->forceFill(['email_status' => ContactSubmission::EMAIL_FAILED, 'email_attempts' => 5, 'email_error' => 'e2a: Service error 503'])->save();

        $this->actingAs($admin)->get(route('admin.contact-submissions.index'))->assertOk()
            ->assertSee('Contact form spam check (Google reCAPTCHA)')
            ->assertSee('Contact form email (e2a)')
            ->assertSee('1 email not sent yet')
            ->assertSee('Email not sent');

        $this->get(route('admin.contact-submissions.show', $submission))->assertOk()
            ->assertSee('Not sent yet')
            ->assertSee('Automatic retries have stopped')
            ->assertSee('Send email again');

        $this->post(route('admin.contact-submissions.resend-email', $submission))->assertRedirect();
        $this->assertSame(ContactSubmission::EMAIL_SENT, $submission->refresh()->email_status);

        $this->post(route('admin.contact-submissions.test-captcha'))->assertSessionHas('status', fn ($s) => str_starts_with($s, 'Spam check test passed'));
    }

    /** @return array<string,mixed> */
    private function payload(): array
    {
        return [
            'name' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'message' => 'We need help with our business process.',
            'g-recaptcha-response' => 'token-123',
        ];
    }
}
