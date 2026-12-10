<?php

namespace Tests\Feature\Translation;

use Itqan\ApiGateway\Models\ApiCallLog;
use Itqan\ApiGateway\Models\ApiIntegration;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationMemory;
use Itqan\TranslationEngine\Models\TranslationRequest;
use Itqan\TranslationEngine\TranslationManager;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;

/** The backup translator slot: empty by default, used only when the main one is down. */
class FallbackTranslatorTest extends TranslationTestCase
{
    private const MAIN = 'https://api.openai.com/v1/chat/completions';
    private const BACKUP = 'https://api.backup-ai.test/v1/chat/completions';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'translation.driver' => 'openai',
            'translation.api.key' => 'sk-main-abcdefghijklmnop',
            'translation.api.model' => 'gpt-6-luna',
            'translation.api.url' => self::MAIN,
        ]);

        Sleep::fake();
        Mail::fake();
        Http::preventStrayRequests();
    }

    private function setUpBackup(): void
    {
        config([
            'translation.fallback.driver' => 'openai_compatible',
            'translation.fallback.name' => 'backup-ai',
            'translation.fallback.key' => 'backup-key-123456789',
            'translation.fallback.url' => self::BACKUP,
            'translation.fallback.model' => 'backup-model-1',
            'integrations.integrations.translation_fallback.allowed_hosts' => ['api.backup-ai.test'],
        ]);
    }

    private function translateOne(): TranslationRequest
    {
        config(['translation.enabled' => false]);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        config(['translation.enabled' => true]);

        $manager = app(TranslationManager::class);
        [$request] = $manager->queueMissing($this->source($item), ['bn']);
        $manager->dispatch([$request]);

        return $request->fresh();
    }

    private function goodAnswer(Request $request, string $model): array
    {
        $sent = json_decode($request->data()['messages'][1]['content'], true);

        return [
            'model' => $model,
            'choices' => [[
                'finish_reason' => 'stop',
                'message' => ['content' => json_encode(['translations' => array_map(fn ($item) => [
                    'id' => $item['id'],
                    'text' => 'বাংলা ' . $item['text'],
                ], $sent['items'])], JSON_UNESCAPED_UNICODE)],
            ]],
            'usage' => ['prompt_tokens' => 100, 'completion_tokens' => 20],
        ];
    }

    public function test_with_no_backup_set_up_a_main_outage_just_fails_as_before(): void
    {
        Http::fake([self::MAIN => Http::response('down', 503)]);

        $request = $this->translateOne();

        $this->assertNull(app(TranslationManager::class)->fallbackProvider());
        $this->assertSame(TranslationRequest::FAILED, $request->status);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'backup-ai'));
    }

    public function test_the_backup_is_used_when_the_main_translator_is_down(): void
    {
        $this->setUpBackup();
        Http::fake([
            self::MAIN => Http::response('down', 503),
            self::BACKUP => fn (Request $r) => Http::response($this->goodAnswer($r, 'backup-model-1')),
        ]);

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::COMPLETED, $request->status);
        $this->assertStringStartsWith('বাংলা ', Translation::query()->where('locale', 'bn')->latest('id')->value('value'));
        $this->assertSame('backup-ai', TranslationMemory::query()->latest('id')->value('provider'));

        // Its own key, only to its own address, and its own health record.
        Http::assertSent(fn (Request $r) => $r->url() === self::BACKUP && $r->hasHeader('Authorization', 'Bearer backup-key-123456789'));
        Http::assertNotSent(fn (Request $r) => $r->url() === self::MAIN && $r->hasHeader('Authorization', 'Bearer backup-key-123456789'));
        $this->assertSame(1, ApiCallLog::query()->where('integration_key', \Itqan\TranslationEngine\TranslatorStatus::FALLBACK)->where('outcome', 'success')->count());
    }

    public function test_the_backup_is_not_used_for_one_bad_answer(): void
    {
        $this->setUpBackup();
        Http::fake([
            self::MAIN => Http::response(['choices' => [['finish_reason' => 'length', 'message' => ['content' => '']]]]),
            self::BACKUP => fn (Request $r) => Http::response($this->goodAnswer($r, 'backup-model-1')),
        ]);

        $this->assertSame(TranslationRequest::FAILED, $this->translateOne()->status);
        Http::assertNotSent(fn (Request $r) => $r->url() === self::BACKUP);
    }

    public function test_the_backup_is_not_used_when_an_admin_switched_translation_off(): void
    {
        $this->setUpBackup();
        ApiIntegration::for(\Itqan\TranslationEngine\TranslatorStatus::MAIN)->update(['enabled' => false]);
        Http::fake();

        $this->assertSame(TranslationRequest::PENDING, $this->translateOne()->status);
        Http::assertNothingSent();
    }

    public function test_when_both_fail_the_work_is_kept_with_both_reasons(): void
    {
        $this->setUpBackup();
        Http::fake([
            self::MAIN => Http::response('down', 503),
            self::BACKUP => Http::response(['error' => ['message' => 'bad key']], 401),
        ]);

        $request = $this->translateOne();

        $this->assertSame(TranslationRequest::FAILED, $request->status);
        $this->assertStringContainsString('Main translator:', $request->error);
        $this->assertStringContainsString('Backup "backup-ai":', $request->error);
        $this->assertStringNotContainsString('backup-key-123456789', $request->error);
    }

    public function test_the_backup_key_is_never_sent_to_another_host(): void
    {
        $this->setUpBackup();
        config(['translation.fallback.url' => 'https://evil.example.com/v1/chat/completions']);
        Http::fake([self::MAIN => Http::response('down', 503)]);

        $this->assertSame(TranslationRequest::FAILED, $this->translateOne()->status);
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'evil.example.com'));
    }

    public function test_the_connection_check_for_the_backup(): void
    {
        $this->artisan('translation:test-connection --fallback')
            ->expectsOutputToContain('No backup translator is set up')
            ->assertFailed();

        $this->setUpBackup();
        Http::fake(['https://api.backup-ai.test/v1/models/*' => Http::response(['id' => 'backup-model-1'])]);

        $this->artisan('translation:test-connection --fallback')
            ->expectsOutputToContain('backup-model-1')
            ->assertSuccessful();
    }
}
