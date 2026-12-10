<?php

namespace Tests\Feature\Translation;

use Itqan\ApiGateway\Mail\ApiFailureAlert;
use Itqan\ApiGateway\Models\ApiCallLog;
use Itqan\ApiGateway\Models\ApiIntegration;
use Itqan\ApiGateway\Models\ApiSettingChange;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationRequest;
use App\Models\User;
use Itqan\TranslationEngine\TranslationManager;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

/**
 * The real translator (step 3) against the ITQAN API standard. OpenAI is
 * never called: every answer is faked, and waits are faked too.
 */
class OpenAiTranslatorTest extends TranslationTestCase
{
    private const KEY = 'sk-test-abcdefghijklmnop1234';
    private const CHAT = 'https://api.openai.com/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'translation.driver' => 'openai',
            'translation.api.key' => self::KEY,
            'translation.api.model' => 'gpt-6-luna',
            'translation.api.url' => self::CHAT,
        ]);

        Sleep::fake();
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function integration(): ApiIntegration
    {
        return ApiIntegration::for(\Itqan\TranslationEngine\TranslatorStatus::MAIN);
    }

    /** One FAQ question, translated into one language only. */
    private function translateOne(string $locale = 'bn'): TranslationRequest
    {
        config(['translation.enabled' => false]);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        config(['translation.enabled' => true]);

        $manager = app(TranslationManager::class);
        [$request] = $manager->queueMissing($this->source($item), [$locale]);
        $manager->dispatch([$request]);

        return $request->fresh();
    }

    /** A correct OpenAI answer that echoes every item with a marker in the target language. */
    private function goodAnswer(Request $request): array
    {
        $sent = json_decode($request->data()['messages'][1]['content'], true);
        $marker = str_contains($sent['target_language'], 'Chinese') ? '中文' : 'বাংলা';

        return [
            'id' => 'chatcmpl-test',
            'model' => 'gpt-6-luna-2026-11',
            'choices' => [[
                'index' => 0,
                'finish_reason' => 'stop',
                'message' => ['role' => 'assistant', 'content' => json_encode(['translations' => array_map(fn ($item) => [
                    'id' => $item['id'],
                    'text' => implode("\n", array_map(fn ($line) => $marker . ' ' . $line, explode("\n", $item['text']))),
                ], $sent['items'])], JSON_UNESCAPED_UNICODE)],
            ]],
            'usage' => ['prompt_tokens' => 600, 'completion_tokens' => 90],
        ];
    }

    /** These answers first, then good ones. */
    private function answers(array $first): void
    {
        Http::fake([self::CHAT => function (Request $r) use (&$first) {
            return $first !== [] ? array_shift($first) : Http::response($this->goodAnswer($r));
        }]);
    }

    public function test_a_good_answer_is_published_logged_and_costed(): void
    {
        $this->integration()->update(['input_price_per_million' => 2, 'output_price_per_million' => 8]);
        Http::fake([self::CHAT => fn (Request $r) => Http::response($this->goodAnswer($r))]);

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::COMPLETED, $request->status);
        $this->assertNotNull($request->correlation_id);
        $live = Translation::query()->where('locale', 'bn')->where('source_id', $request->source_id)->firstOrFail();
        $this->assertSame('বাংলা How fast do you reply?', $live->value);
        $this->assertSame('ai', $live->origin);

        $log = ApiCallLog::query()->sole();
        $this->assertSame(ApiCallLog::SUCCESS, $log->outcome);
        $this->assertSame($request->correlation_id, $log->correlation_id);
        $this->assertSame(600, $log->input_tokens);
        $this->assertSame(90, $log->output_tokens);
        $this->assertSame('gpt-6-luna-2026-11', $log->model);
        $this->assertEqualsWithDelta((600 * 2 + 90 * 8) / 1_000_000, (float) $log->cost_usd, 0.000001);

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer ' . self::KEY)
            && $r->hasHeader('X-Client-Request-Id', $request->correlation_id)
            && $r['model'] === 'gpt-6-luna'
            && str_contains($r['messages'][0]['content'], 'ITQAN'));
        $this->assertNull($this->integration()->last_failure_at);
    }

    public function test_temporary_errors_are_retried_with_growing_waits_then_succeed(): void
    {
        $this->answers([
            Http::response(['error' => ['message' => 'Server busy']], 503),
            Http::response(['error' => ['message' => 'Server busy']], 500),
        ]);

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::COMPLETED, $request->status);
        Http::assertSentCount(3);
        Sleep::assertSleptTimes(2);
        $this->assertSame(['retrying', 'retrying', 'success'], ApiCallLog::query()->orderBy('id')->pluck('outcome')->all());
        $this->assertSame([1, 2, 3], ApiCallLog::query()->orderBy('id')->pluck('attempt')->all());
        $this->assertSame(1, ApiCallLog::query()->distinct()->count('correlation_id'));
    }

    public function test_retry_after_from_the_provider_is_respected(): void
    {
        $this->answers([Http::response(['error' => ['message' => 'Slow down']], 429, ['Retry-After' => '2'])]);

        $this->assertSame(TranslationRequest::COMPLETED, $this->translateOne()->status);
        Sleep::assertSequence([Sleep::for(2000)->milliseconds()]);
    }

    public function test_it_stops_after_three_retries_and_lands_on_the_notice_board(): void
    {
        Http::fake([self::CHAT => Http::response(['error' => ['message' => 'Down']], 503)]);

        $request = $this->translateOne();

        Http::assertSentCount(4);
        $this->assertSame(TranslationRequest::FAILED, $request->status);
        $this->assertSame('server_error', $request->error_category);
        $this->assertSame(['retrying', 'retrying', 'retrying', 'failed'], ApiCallLog::query()->orderBy('id')->pluck('outcome')->all());
        $this->assertSame(1, $this->integration()->consecutive_failures);

        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp])
            ->get(route('translation-engine.translator'))
            ->assertOk()
            ->assertSee('Notice board')
            ->assertSee('The service had an error')
            ->assertSee('Try again');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('1 failed translation');
    }

    public function test_time_outs_are_retried_and_recorded(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 30001 milliseconds'));

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::FAILED, $request->status);
        $this->assertSame('timeout', $request->error_category);
        $this->assertSame(4, ApiCallLog::query()->count());
    }

    public function test_a_wrong_key_is_not_retried_and_the_owner_is_emailed(): void
    {
        $this->integration()->update(['alert_email' => 'owner@example.test']);
        Http::fake([self::CHAT => Http::response(['error' => ['message' => 'Incorrect API key provided: ' . self::KEY, 'code' => 'invalid_api_key']], 401)]);

        $request = $this->translateOne();

        Http::assertSentCount(1);
        Sleep::assertNeverSlept();
        $this->assertSame(TranslationRequest::FAILED, $request->status);
        $this->assertSame('auth', $request->error_category);
        Mail::assertSent(ApiFailureAlert::class, fn (ApiFailureAlert $mail) => $mail->hasTo('owner@example.test') && $mail->category === 'auth');

        // The key never reaches the log, the request or the email.
        $this->assertStringNotContainsString(self::KEY, (string) ApiCallLog::query()->value('error_message'));
        $this->assertStringContainsString('[key hidden]', (string) ApiCallLog::query()->value('error_message'));
        $this->assertStringNotContainsString(self::KEY, (string) $request->error);
    }

    public function test_the_same_alert_is_emailed_only_once_an_hour(): void
    {
        $this->integration()->update(['alert_email' => 'owner@example.test']);
        Http::fake([self::CHAT => Http::response(['error' => ['message' => 'bad key']], 401)]);

        $this->translateOne('bn');
        $manager = app(TranslationManager::class);
        $source = \Itqan\TranslationEngine\Models\TranslationSource::query()->where('source_type', 'home_section_item')->firstOrFail();
        $manager->dispatch($manager->queueMissing($source, ['zh-CN']));

        Http::assertSentCount(2);
        Mail::assertSent(ApiFailureAlert::class, 1);
    }

    public function test_out_of_credit_is_not_retried(): void
    {
        Http::fake([self::CHAT => Http::response(['error' => ['message' => 'You exceeded your current quota', 'code' => 'insufficient_quota']], 429)]);

        $request = $this->translateOne();

        Http::assertSentCount(1);
        $this->assertSame('quota', $request->error_category);
    }

    public function test_an_unusable_answer_is_rejected_and_not_published(): void
    {
        Http::fake([self::CHAT => Http::sequence()
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'Sure! Here you go.']]]])
            ->push(['choices' => [['finish_reason' => 'length', 'message' => ['content' => '{"translations":[']]]])
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => '{"translations":[{"id":"other","text":"বাংলা"}]}']]]])]);

        $first = $this->translateOne();
        $this->assertSame('invalid_response', $first->error_category);
        Http::assertSentCount(1);

        foreach ([2, 3] as $n) {
            \Itqan\TranslationEngine\Console\RetryFailedCommand::reset($first);
            app(TranslationManager::class)->dispatch([$first]);
            $this->assertSame('invalid_response', $first->fresh()->error_category);
        }

        $this->assertSame(0, Translation::query()->count());
        $this->assertSame(0, $this->integration()->consecutive_failures, 'one bad answer says nothing about the service');
    }

    public function test_a_translation_that_breaks_the_rules_is_rejected(): void
    {
        Http::fake([self::CHAT => function (Request $r) {
            $id = json_decode($r['messages'][1]['content'], true)['items'][0]['id'];

            return Http::response(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => json_encode(['translations' => [['id' => $id, 'text' => 'How fast do you reply?']]])]]]]);
        }]);

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::FAILED, $request->status);
        $this->assertSame('rejected', $request->error_category);
        $this->assertSame(0, Translation::query()->count());
    }

    public function test_nothing_is_sent_when_switched_off_and_the_work_waits(): void
    {
        $this->integration()->update(['enabled' => false]);
        Http::fake();

        $request = $this->translateOne();

        Http::assertNothingSent();
        $this->assertSame(TranslationRequest::PENDING, $request->status);
        $this->assertSame('paused', $request->error_category);
        $this->assertSame(0, $request->attempts, 'waiting does not count as a try');
        $this->assertTrue($request->next_retry_at->isFuture());
    }

    public function test_nothing_is_sent_once_the_monthly_budget_is_used_up(): void
    {
        $this->integration()->update(['monthly_budget_usd' => 1, 'alert_email' => 'owner@example.test']);
        ApiCallLog::query()->create(['integration_key' => \Itqan\TranslationEngine\TranslatorStatus::MAIN, 'operation' => 'translate', 'correlation_id' => 'x', 'outcome' => 'success', 'cost_usd' => 1.2]);
        Http::fake();

        $request = $this->translateOne();

        Http::assertNothingSent();
        $this->assertSame(TranslationRequest::PENDING, $request->status);
        $this->assertSame('budget', $request->error_category);
        Mail::assertSent(ApiFailureAlert::class, fn ($mail) => $mail->category === 'budget');
    }

    public function test_repeated_failures_open_the_circuit_breaker(): void
    {
        $this->integration()->update(['consecutive_failures' => 4]);
        Http::fake([self::CHAT => Http::response(['error' => ['message' => 'bad key']], 401)]);

        $this->translateOne('bn');
        $this->assertTrue($this->integration()->circuitOpen());

        $manager = app(TranslationManager::class);
        $source = \Itqan\TranslationEngine\Models\TranslationSource::query()->where('source_type', 'home_section_item')->firstOrFail();
        [$next] = $manager->queueMissing($source, ['zh-CN']);
        $manager->dispatch([$next]);

        Http::assertSentCount(1);
        $this->assertSame('circuit_open', $next->fresh()->error_category);
        $this->assertSame(TranslationRequest::PENDING, $next->fresh()->status);

        // Resuming from the admin clears the pause.
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp])
            ->post(route('translation-engine.translator.resume'))->assertSessionHasNoErrors();
        $this->assertFalse($this->integration()->circuitOpen());
    }

    public function test_the_key_is_never_sent_to_another_host_or_over_http(): void
    {
        config(['translation.api.url' => 'http://api.openai.com/v1/chat/completions']);
        Http::fake();

        $request = $this->translateOne();

        Http::assertNothingSent();
        $this->assertSame('insecure', $request->error_category);

        config(['translation.api.url' => 'https://evil.example.com/v1/chat/completions']);
        $this->assertSame('insecure', $this->translateOneMore()->error_category);
        Http::assertNothingSent();
    }

    private function translateOneMore(): TranslationRequest
    {
        $manager = app(TranslationManager::class);
        $source = \Itqan\TranslationEngine\Models\TranslationSource::query()->where('source_type', 'home_section_item')->firstOrFail();
        [$request] = $manager->queueMissing($source, ['zh-CN']);
        $manager->dispatch([$request]);

        return $request->fresh();
    }

    public function test_connection_test_is_free_and_reports_problems(): void
    {
        Http::fake([
            'https://api.openai.com/v1/models/gpt-6-luna' => Http::sequence()
                ->push(['id' => 'gpt-6-luna', 'object' => 'model'])
                ->push(['error' => ['message' => 'The model does not exist']], 404),
        ]);
        $this->integration()->update(['enabled' => false]);

        $this->artisan('translation:test-connection')->expectsOutputToContain('Connected')->assertSuccessful();
        $this->artisan('translation:test-connection')->expectsOutputToContain('Model or address not found')->assertFailed();

        Http::assertSent(fn (Request $r) => $r->method() === 'GET' && $r->url() === 'https://api.openai.com/v1/models/gpt-6-luna');
        $this->assertSame(['test_connection', 'test_connection'], ApiCallLog::query()->pluck('operation')->all());
    }

    public function test_admin_settings_are_validated_and_recorded(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $as = $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp]);

        $as->put(route('translation-engine.translator.update'), ['alert_email' => 'not-an-email'])->assertSessionHasErrors('alert_email');

        $as->put(route('translation-engine.translator.update'), [
            'owner_name' => 'Web team',
            'alert_email' => 'owner@example.test',
            'monthly_budget_usd' => '20',
            'input_price_per_million' => '1.5',
            'output_price_per_million' => '6',
        ])->assertSessionHasNoErrors();

        $integration = $this->integration();
        $this->assertSame('Web team', $integration->owner_name);
        $this->assertSame('20.00', (string) $integration->monthly_budget_usd);
        $this->assertSame(5, ApiSettingChange::query()->count());

        $as->post(route('translation-engine.translator.toggle'), ['enabled' => 0]);
        $this->assertFalse($this->integration()->enabled);
        $this->assertSame(6, ApiSettingChange::query()->count());

        $as->get(route('translation-engine.translator'))
            ->assertOk()
            ->assertSee('Settings history')
            ->assertSee('Switched off')
            ->assertDontSee(self::KEY)
            ->assertSee('…1234');
    }

    public function test_estimate_and_a_small_test_batch(): void
    {
        $this->integration()->update(['input_price_per_million' => 2, 'output_price_per_million' => 8]);
        config(['translation.enabled' => false]);
        $section = $this->faqSection();
        foreach (range(1, 4) as $n) {
            $this->faq($section, 'Question number ' . $n . '?');
        }
        config(['translation.enabled' => true]);
        Http::fake([self::CHAT => fn (Request $r) => Http::response($this->goodAnswer($r))]);

        $this->artisan('translation:estimate')->expectsOutputToContain('Nothing was sent')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('translation:backfill', ['--limit' => 3])->expectsOutputToContain('Stopped at the limit of 3')->assertSuccessful();
        $this->assertLessThanOrEqual(4, TranslationRequest::query()->count());
        $this->assertGreaterThanOrEqual(3, TranslationRequest::query()->count());
    }
}
