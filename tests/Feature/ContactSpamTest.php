<?php

namespace Tests\Feature;

use App\Mail\ContactInquiryReceived;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Services\Frontend\ContactSpamGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Spam that gets past the CAPTCHA: kept in the Spam tab with the reason and not
 * emailed, while real messages are saved and emailed as before.
 */
class ContactSpamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        config([
            'itqan_contact.captcha.enabled' => false,
            'itqan_contact.spam.enabled' => true,
            'itqan_contact.spam.min_seconds' => 3,
            'itqan_contact.recipient_email' => 'aminul@itqanconsulting.com',
        ]);
    }

    /** A message as sent by a person who opened the form 20 seconds ago. */
    private function send(array $overrides = [], int $afterSeconds = 20): void
    {
        $token = ContactSpamGuard::startToken();
        $this->travel($afterSeconds)->seconds();

        $this->post(route('contact.submit'), array_merge([
            'name' => 'Real Person',
            'email' => 'person@example.com',
            'message' => 'We would like help to improve our order process, please call us.',
            ContactSpamGuard::STARTED => $token,
            ContactSpamGuard::TRAP => '',
        ], $overrides))->assertSessionHas('status', 'contact.thanks');
    }

    public function test_a_normal_message_is_saved_and_emailed(): void
    {
        $this->send();

        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
        Mail::assertSent(ContactInquiryReceived::class);
    }

    public function test_link_tags_like_the_screenshot_spam_are_kept_as_spam_and_not_emailed(): void
    {
        $this->send(['message' => 'Which way would you remove artifacts from audio[url=https://spam.example.top]fix[/url] before processing? Thanks for the answer.']);

        $row = ContactSubmission::query()->sole();
        $this->assertSame('spam', $row->status);
        $this->assertStringContainsString('link tags', (string) $row->spam_reason);
        Mail::assertNothingSent();
    }

    public function test_a_real_message_is_emailed_right_away_to_the_itqan_inbox_with_its_content(): void
    {
        $this->send(['name' => 'Nadia Rahman', 'email' => 'nadia@company.example', 'message' => 'Please help us plan our ERP rollout next quarter.']);

        // Sent during the request itself (not queued for later).
        Mail::assertSent(ContactInquiryReceived::class, fn (ContactInquiryReceived $mail) => $mail->hasTo('aminul@itqanconsulting.com')
            && $mail->hasReplyTo('nadia@company.example')
            && str_contains($mail->render(), 'Please help us plan our ERP rollout next quarter.'));
        Mail::assertNothingQueued();
        $this->assertSame(ContactSubmission::EMAIL_SENT, ContactSubmission::query()->sole()->email_status);
    }

    public function test_a_sales_pitch_with_several_spam_phrases_is_spam(): void
    {
        $this->send(['message' => 'Hello, I noticed your website is not on the first page of Google. Our SEO services and backlinks will fix it.']);

        $row = ContactSubmission::query()->sole();
        $this->assertSame('spam', $row->status);
        $this->assertStringContainsString('spam phrases', (string) $row->spam_reason);
        Mail::assertNothingSent();
    }

    public function test_a_real_client_asking_about_seo_once_is_not_spam(): void
    {
        $this->send(['message' => 'We are rebuilding our website and also want advice on SEO services for local customers.']);

        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
        Mail::assertSent(ContactInquiryReceived::class);
    }

    public function test_a_message_in_another_script_with_a_random_name_is_spam(): void
    {
        $this->send(['name' => 'hFgTkWqLzR', 'message' => 'Здравствуйте, предлагаем недорогое продвижение вашего сайта в поисковых системах.']);

        $row = ContactSubmission::query()->sole();
        $this->assertSame('spam', $row->status);
        $this->assertStringContainsString('random letters', (string) $row->spam_reason);
        Mail::assertNothingSent();
    }

    public function test_bangla_and_chinese_messages_and_ordinary_names_are_fine(): void
    {
        $this->send(['name' => 'Rahman', 'message' => 'আমাদের ব্যবসার জন্য একটি ওয়েবসাইট দরকার, অনুগ্রহ করে যোগাযোগ করুন।']);
        $this->send(['name' => 'McDonald', 'email' => 'zh@example.com', 'message' => '我们需要帮助改进我们的项目管理流程，请与我们联系，谢谢您的帮助。']);

        $this->assertSame(['unread', 'unread'], ContactSubmission::query()->orderBy('id')->pluck('status')->all());
        Mail::assertSent(ContactInquiryReceived::class, 2);
    }

    public function test_the_hidden_trap_field_marks_a_bot(): void
    {
        $this->send([ContactSpamGuard::TRAP => 'http://bot.example']);

        $this->assertSame('spam', ContactSubmission::query()->sole()->status);
        Mail::assertNothingSent();
    }

    public function test_sending_faster_than_a_person_can_type_is_spam(): void
    {
        $this->send([], 1);

        $row = ContactSubmission::query()->sole();
        $this->assertSame('spam', $row->status);
        $this->assertStringContainsString('seconds of opening the form', (string) $row->spam_reason);
    }

    public function test_a_disposable_email_address_is_spam(): void
    {
        $this->send(['email' => 'lenk44@pokamail.com']);

        $this->assertSame('spam', ContactSubmission::query()->sole()->status);
    }

    public function test_one_link_in_a_real_message_is_fine(): void
    {
        $this->send(['message' => 'Our current process is described at https://example.com/process and we need help improving it.']);

        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
        Mail::assertSent(ContactInquiryReceived::class);
    }

    public function test_a_missing_form_timer_alone_does_not_flag_a_message(): void
    {
        $this->post(route('contact.submit'), ['name' => 'Real Person', 'email' => 'person@example.com', 'message' => 'Please contact us about a small project.'])
            ->assertSessionHas('status', 'contact.thanks');

        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
    }

    public function test_the_same_long_message_twice_is_spam_the_second_time(): void
    {
        $this->send();
        $this->send(['email' => 'someone-else@example.com']);

        $this->assertSame(['unread', 'spam'], ContactSubmission::query()->orderBy('id')->pluck('status')->all());
    }

    public function test_the_filter_can_be_switched_off(): void
    {
        config(['itqan_contact.spam.enabled' => false]);

        $this->send(['message' => 'See [url=https://x.example]this[/url] for details about what we need.']);

        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
    }

    public function test_the_form_carries_the_trap_and_the_timer(): void
    {
        $html = view('frontend.partials.site.enquiry-form', ['section' => [], 'errors' => new \Illuminate\Support\ViewErrorBag()])->render();

        $this->assertStringContainsString('name="trap_url"', $html);
        $this->assertStringContainsString('name="form_started"', $html);
        // The timer value is one the server can read back.
        preg_match('/name="form_started" value="([^"]+)"/', $html, $m);
        $this->assertNotEmpty($m[1]);
        $this->assertSame((string) now()->timestamp, \Illuminate\Support\Facades\Crypt::decryptString(html_entity_decode($m[1])));
    }

    public function test_the_admin_keeps_spam_apart_and_can_move_messages_both_ways(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $real = ContactSubmission::query()->create(['name' => 'Real', 'email' => 'real@example.com', 'message' => 'A real message about a project.', 'status' => 'unread']);
        $spam = ContactSubmission::query()->create(['name' => 'Bot', 'email' => 'bot@example.com', 'message' => 'Buy things', 'status' => 'spam', 'spam_reason' => 'Link tags such as [url=...].']);

        $this->actingAs($admin);

        // Inbox: the real one only, and unread counts ignore spam.
        $this->get(route('admin.contact-submissions.index'))->assertOk()
            ->assertSee('A real message')
            ->assertDontSee('Buy things')
            ->assertSee('1 total');

        // Spam tab: the spam with the reason.
        $this->get(route('admin.contact-submissions.index', ['view' => 'spam']))->assertOk()
            ->assertSee('Buy things')
            ->assertDontSee('A real message')
            ->assertSee('Link tags such as [url=...].');

        $this->get(route('admin.contact-submissions.show', $spam))->assertOk()->assertSee('This is not spam');
        $this->assertSame('spam', $spam->fresh()->status, 'opening spam does not mark it as read');

        // Not spam: moves back and the email is sent now.
        $this->post(route('admin.contact-submissions.not-spam', $spam))->assertRedirect();
        $this->assertSame('unread', $spam->fresh()->status);
        Mail::assertSent(ContactInquiryReceived::class);

        // Mark as spam.
        $this->post(route('admin.contact-submissions.spam', $real))->assertRedirect();
        $this->assertSame('spam', $real->fresh()->status);

        // Delete all spam.
        $this->delete(route('admin.contact-submissions.destroy-spam'))->assertRedirect();
        $this->assertSame(1, ContactSubmission::query()->count());
        $this->assertSame('unread', ContactSubmission::query()->sole()->status);
    }

    public function test_the_cleanup_command_moves_old_spam_and_changes_nothing_in_a_dry_run(): void
    {
        $spam = ContactSubmission::query()->create(['name' => 'Sophiebog', 'email' => 'lenk44@pokamail.com', 'message' => 'remove artifacts [url=https://vocaltexturefix.top]fix[/url] before processing', 'status' => 'unread']);
        $real = ContactSubmission::query()->create(['name' => 'Real', 'email' => 'real@example.com', 'message' => 'A real message about a project.', 'status' => 'unread']);

        $this->artisan('contact:flag-spam', ['--dry-run' => true])->expectsOutputToContain('1 message(s) would move to Spam')->assertSuccessful();
        $this->assertSame('unread', $spam->fresh()->status);

        $this->artisan('contact:flag-spam')->expectsOutputToContain('1 message(s) moved to Spam')->assertSuccessful();
        $this->assertSame('spam', $spam->fresh()->status);
        $this->assertNotEmpty($spam->fresh()->spam_reason);
        $this->assertSame('unread', $real->fresh()->status);
    }

    /** StopForumSpam answer: domain listed / address listed / IP listed / clean. */
    private function reputation(array $answer): void
    {
        config(['itqan_contact.spam.reputation.enabled' => true]);
        Http::fake(['api.stopforumspam.org/*' => Http::response(array_merge(['success' => 1], $answer))]);
    }

    public function test_a_polite_message_from_a_listed_spam_domain_is_kept_as_spam(): void
    {
        // Like the "generated vocal sketches" bot messages: no link, no sales words.
        $this->reputation(['email' => ['appears' => 1, 'frequency' => 255, 'confidence' => 99.95, 'blacklisted' => 1]]);

        $this->send([
            'name' => 'Sophiebog',
            'email' => 'Lenk44@mail220v.org',
            'company' => 'google',
            'message' => 'I am organizing generated vocal sketches into a small sample library. Some excerpts are in different keys.',
        ]);

        $saved = ContactSubmission::query()->sole();
        $this->assertSame('spam', $saved->status);
        $this->assertStringContainsString('mail220v.org', $saved->spam_reason);
        Mail::assertNothingSent();

        // The visitor's address itself is never sent: only its hash and the domain.
        Http::assertSent(function ($request): bool {
            $url = urldecode($request->url());

            return ! str_contains(strtolower($url), 'lenk44@')
                && str_contains($url, 'emailhash=' . md5('lenk44@mail220v.org'))
                && str_contains($url, 'email=check@mail220v.org');
        });
    }

    public function test_a_listed_address_or_ip_is_kept_as_spam(): void
    {
        $this->reputation(['emailhash' => ['appears' => 1, 'frequency' => 4, 'confidence' => 80]]);
        $this->send();
        $this->assertSame('spam', ContactSubmission::query()->latest('id')->first()->status);

        $this->reputation(['ip' => ['appears' => 1, 'frequency' => 40, 'confidence' => 75]]);
        $this->send(['email' => 'other@example.com']);
        $this->assertSame('spam', ContactSubmission::query()->latest('id')->first()->status);
    }

    public function test_a_clean_sender_or_an_unreachable_list_does_not_block_a_real_message(): void
    {
        $this->reputation(['ip' => ['appears' => 0, 'frequency' => 0], 'email' => ['appears' => 0, 'frequency' => 0]]);
        $this->send();
        $this->assertSame('unread', ContactSubmission::query()->sole()->status);

        config(['itqan_contact.spam.reputation.enabled' => true]);
        Http::fake(['api.stopforumspam.org/*' => Http::response('down', 503)]);
        $this->send(['email' => 'second@example.com', 'message' => 'A second real enquiry about our warehouse software, please call.']);
        $this->assertSame('unread', ContactSubmission::query()->latest('id')->first()->status);
        Mail::assertSent(ContactInquiryReceived::class, 2);
    }

    public function test_the_clean_up_command_moves_older_messages_from_listed_senders(): void
    {
        $old = ContactSubmission::query()->create([
            'name' => 'JackRece', 'email' => 'Leni31@mail220v.org', 'status' => 'unread',
            'message' => 'I am assembling a short podcast trailer where generated music fades into recorded dialogue.',
            'ip_address' => '203.0.113.9',
        ]);
        $this->reputation(['email' => ['appears' => 1, 'frequency' => 255, 'confidence' => 99.95, 'blacklisted' => 1]]);

        Artisan::call('contact:flag-spam');

        $this->assertSame('spam', $old->fresh()->status);
    }
}
