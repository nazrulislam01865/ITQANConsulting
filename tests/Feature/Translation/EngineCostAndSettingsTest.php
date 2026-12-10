<?php

namespace Tests\Feature\Translation;

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Itqan\ApiGateway\Models\ApiCallLog;
use Itqan\ApiGateway\Models\ApiIntegration;
use Itqan\TranslationEngine\Jobs\DispatchPendingTranslations;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationMemory;
use Itqan\TranslationEngine\Models\TranslationRequest;
use Itqan\TranslationEngine\SharedMemory;
use Itqan\TranslationEngine\TranslationManager;
use Itqan\TranslationEngine\TranslationMemoryService;
use Itqan\TranslationEngine\TranslatorStatus;

/** The engine as a package: fewer, cheaper calls; shared memory; languages added in the admin. */
class EngineCostAndSettingsTest extends TranslationTestCase
{
    private const CHAT = 'https://api.openai.com/v1/chat/completions';

    /** @var list<array<string,mixed>> */
    private array $sent = [];

    private function useOpenAi(): void
    {
        config([
            'translation.driver' => 'openai',
            'translation.api.key' => 'sk-test-abcdefghijklmnop1234',
            'translation.api.model' => 'gpt-6-luna',
            'translation.api.url' => self::CHAT,
        ]);
        Sleep::fake();
        Mail::fake();
        Http::preventStrayRequests();

        Http::fake([self::CHAT => function (Request $request) {
            $this->sent[] = $request->data();
            $payload = json_decode($request->data()['messages'][1]['content'], true);

            return Http::response([
                'id' => 'chatcmpl-test',
                'model' => $request->data()['model'],
                'choices' => [[
                    'index' => 0,
                    'finish_reason' => 'stop',
                    'message' => ['role' => 'assistant', 'content' => json_encode(['translations' => array_map(
                        fn ($item) => ['id' => $item['id'], 'text' => 'বাংলা ' . $item['text']],
                        $payload['items'],
                    )], JSON_UNESCAPED_UNICODE)],
                ]],
                'usage' => ['prompt_tokens' => 1200, 'completion_tokens' => 90, 'prompt_tokens_details' => ['cached_tokens' => 1024]],
            ]);
        }]);
    }

    /** Several FAQ questions waiting for Bangla, then sent. */
    private function queueQuestions(array $questions): void
    {
        config(['translation.enabled' => false]);
        $section = $this->faqSection();
        $items = array_map(fn ($q) => $this->faq($section, $q), $questions);
        config(['translation.enabled' => true]);

        $manager = app(TranslationManager::class);
        $created = [];
        foreach ($items as $item) {
            array_push($created, ...$manager->queueMissing($this->source($item), ['bn']));
        }
        $manager->dispatch($created);
    }

    public function test_texts_waiting_together_go_in_one_call_with_a_strict_answer_form(): void
    {
        $this->useOpenAi();
        $this->queueQuestions(['How fast do you reply?', 'Do you work remotely?', 'Can you train our team?']);

        $this->assertCount(1, $this->sent, 'three texts, one call');
        $this->assertCount(3, json_decode($this->sent[0]['messages'][1]['content'], true)['items']);
        $this->assertSame('json_schema', $this->sent[0]['response_format']['type']);
        $this->assertTrue($this->sent[0]['response_format']['json_schema']['strict']);
        $this->assertArrayHasKey('max_completion_tokens', $this->sent[0]);
        $this->assertSame(3, TranslationRequest::query()->where('status', TranslationRequest::COMPLETED)->count());
    }

    public function test_the_instructions_do_not_change_with_the_language_so_they_can_be_cached(): void
    {
        $this->useOpenAi();
        Language::query()->where('code', 'zh-CN')->update(['is_active' => true]);
        config(['translation.enabled' => false]);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        config(['translation.enabled' => true]);

        $manager = app(TranslationManager::class);
        $manager->dispatch($manager->queueMissing($this->source($item), ['bn']));
        $manager->dispatch($manager->queueMissing($this->source($item), ['zh-CN']));

        $this->assertCount(2, $this->sent);
        $this->assertSame($this->sent[0]['messages'][0]['content'], $this->sent[1]['messages'][0]['content']);
        $this->assertStringContainsString('Bangla', $this->sent[0]['messages'][1]['content']);
    }

    public function test_cached_tokens_are_logged_and_charged_at_the_cached_price(): void
    {
        $this->useOpenAi();
        ApiIntegration::for(TranslatorStatus::MAIN)->update([
            'input_price_per_million' => 2, 'cached_input_price_per_million' => 0.5, 'output_price_per_million' => 8,
        ]);
        $this->queueQuestions(['How fast do you reply?']);

        $log = ApiCallLog::query()->latest('id')->firstOrFail();
        $this->assertSame(1024, (int) $log->cached_input_tokens);
        // (1200 - 1024) × 2 + 1024 × 0.5 + 90 × 8, per million.
        $this->assertEqualsWithDelta((176 * 2 + 1024 * 0.5 + 90 * 8) / 1_000_000, (float) $log->cost_usd, 0.0000001);
    }

    public function test_short_plain_texts_use_the_small_model_when_one_is_set(): void
    {
        $this->useOpenAi();
        config(['translation.api.small_model' => 'gpt-6-luna-mini']);
        $this->queueQuestions(['How fast do you reply?']);

        $this->assertSame('gpt-6-luna-mini', $this->sent[0]['model']);
    }

    public function test_after_an_edit_translation_waits_so_quick_changes_cost_one_call(): void
    {
        // The wait needs a real queue to hold the work.
        config(['translation.cost.debounce_seconds' => 60, 'translation.queue.connection' => 'database']);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);

        $this->assertSame(0, $this->provider->calls, 'nothing is sent straight after saving');
        $this->assertTrue(TranslationRequest::query()->where('status', TranslationRequest::PENDING)->where('next_retry_at', '>', now())->exists());

        $this->travel(3)->minutes();
        config(['translation.queue.connection' => 'sync']);
        app()->call([new DispatchPendingTranslations(), 'handle']);

        $translated = $this->provider->texts;
        $this->assertNotContains('bn:How fast do you reply?', $translated, 'the first wording was never paid for');
        $this->assertContains('bn:How quickly do you reply?', $translated);
    }

    public function test_without_a_queue_an_edit_is_translated_at_once(): void
    {
        config(['translation.cost.debounce_seconds' => 60]);
        $this->faq($this->faqSection(), 'How fast do you reply?');

        $this->assertContains('bn:How fast do you reply?', $this->provider->texts);
    }

    public function test_work_left_by_a_run_that_stopped_is_finished_from_the_languages_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        Language::query()->where('code', 'bn')->update(['auto_translate' => true]);
        Translation::query()->where('locale', 'bn')->delete();

        // A call cut off by a time limit: still "processing", its claim run out.
        $stuck = TranslationRequest::query()->where('locale', 'bn')->where('source_id', $this->source($item)->id)->firstOrFail();
        $stuck->forceFill(['status' => TranslationRequest::PROCESSING, 'lease_expires_at' => now()->subMinute(), 'lease_token' => 'old'])->save();

        $asAdmin = fn () => $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp]);
        $asAdmin()->get(route('translation-engine.languages.index'))->assertSee('Finish translating')->assertSee('1 text still to translate');

        $asAdmin()->post(route('translation-engine.languages.translate-all', Language::query()->where('code', 'bn')->first()))->assertRedirect();

        $this->assertSame(TranslationRequest::COMPLETED, $stuck->fresh()->status);
        $asAdmin()->get(route('translation-engine.languages.index'))->assertDontSee('Finish translating');
    }

    public function test_shared_memory_is_off_by_default_and_reused_between_projects_when_on(): void
    {
        config(['translation.driver' => 'openai']);
        $this->assertFalse(app(SharedMemory::class)->enabled());

        config(['translation.memory.shared.enabled' => true, 'translation.memory.shared.scope' => 'client-a']);
        $shared = app(SharedMemory::class);
        $this->assertTrue($shared->install());

        // Another project of the same client translated this text.
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);
        $memory = app(TranslationMemoryService::class);
        $key = $memory->key($source, 'bn');
        DB::table('translation_shared_memory')->insert([
            'scope' => 'client-a', 'memory_key' => $key, 'source_locale' => 'en', 'target_locale' => 'bn',
            'format' => $source->content_format, 'source_text' => $source->source_text, 'value' => 'আপনারা কত দ্রুত উত্তর দেন?',
            'provider' => 'openai', 'model' => 'gpt-6-luna', 'project' => 'Client A shop', 'reusable' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $found = $memory->find($key);
        $this->assertSame('আপনারা কত দ্রুত উত্তর দেন?', $found?->value);
        $this->assertSame('shared', $found->origin);

        // Another client's memory is never used.
        config(['translation.memory.shared.scope' => 'client-b']);
        TranslationMemory::query()->delete();
        $this->assertNull($memory->find($key));

        // This project's new translations are offered to the others; switched off, they are withdrawn.
        config(['translation.memory.shared.scope' => 'client-a']);
        $entry = $memory->remember($source, 'zh-CN', '你们回复有多快？', 'openai', 'gpt-6-luna', []);
        $this->assertTrue(DB::table('translation_shared_memory')->where('memory_key', $entry->memory_key)->where('reusable', true)->exists());
        $shared->withdraw($entry->memory_key);
        $this->assertFalse((bool) DB::table('translation_shared_memory')->where('memory_key', $entry->memory_key)->value('reusable'));
    }

    public function test_demo_text_is_never_shared(): void
    {
        config(['translation.memory.shared.enabled' => true, 'translation.memory.shared.scope' => 'client-a']);
        app(SharedMemory::class)->install();

        $this->faq($this->faqSection(), 'How fast do you reply?');

        $this->assertGreaterThan(0, $this->provider->calls);
        $this->assertSame(0, DB::table('translation_shared_memory')->count());
    }

    public function test_a_language_is_added_from_the_list_and_served_at_its_own_address(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $asAdmin = fn () => $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp]);

        $asAdmin()->get(route('translation-engine.languages.index'))->assertOk()->assertSee('Add a language')->assertSee('French');

        $asAdmin()->post(route('translation-engine.languages.store'), [
            'catalogue' => 'fr', 'code' => 'fr', 'name' => 'French', 'native_name' => 'français', 'slug' => 'fr',
            'short_label' => 'FR', 'script' => 'Latn', 'digits' => 'latn', 'prompt_name' => 'French (France)',
        ])->assertRedirect(route('translation-engine.languages.index'));

        $french = Language::query()->where('code', 'fr')->firstOrFail();
        $this->assertFalse($french->is_public);
        $this->assertSame('ltr', $french->direction);

        // Not shown to visitors yet, but the admin can preview it.
        $asAdmin()->get('/fr')->assertOk()->assertSee('<html lang="fr" dir="ltr">', false);
        $this->asGuest()->get('/fr')->assertNotFound();

        $french->update(['is_public' => true]);
        $this->get('/fr')->assertOk();

        // The health check and reserved words are never taken for a language.
        $this->get('/up')->assertOk();
        $asAdmin()->post(route('translation-engine.languages.store'), [
            'code' => 'xx', 'name' => 'Test', 'native_name' => 'Test', 'slug' => 'admin', 'short_label' => 'XX',
            'script' => 'Latn', 'digits' => 'latn', 'prompt_name' => 'Test',
        ])->assertSessionHasErrors('slug');
    }

    private function asGuest(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->flushSession();
    }

    public function test_type_settings_follow_the_writing_system_so_no_language_needs_its_own_css(): void
    {
        $this->assertNull(\Itqan\TranslationEngine\Support\Scripts::typography('Latn'));
        $this->assertSame('rtl', \Itqan\TranslationEngine\Support\Scripts::typography('Arab')['group']);
        $this->assertSame('cjk', \Itqan\TranslationEngine\Support\Scripts::typography('Hans')['group']);
        $this->assertSame('tall', \Itqan\TranslationEngine\Support\Scripts::typography('Beng')['group']);
        $this->assertSame('tall', \Itqan\TranslationEngine\Support\Scripts::typography('Xxxx')['group'], 'an unknown script gets the safe settings');

        // A language added in the admin gets them on its pages, with no CSS written for it.
        Language::query()->create(['code' => 'ur', 'name' => 'Urdu', 'native_name' => 'اردو', 'slug' => 'ur', 'script' => 'Arab', 'digits' => 'arabext', 'is_active' => true, 'is_public' => true, 'auto_translate' => false, 'sort_order' => 50]);
        $this->get('/ur')->assertOk()->assertSee('dir="rtl" data-typo="rtl"', false)->assertSee('--t-heading-lh: 1.3', false);
        $this->get('/')->assertDontSee('data-typo', false);
    }

    public function test_a_right_to_left_script_makes_the_language_right_to_left(): void
    {
        $arabic = Language::query()->create([
            'code' => 'ar', 'name' => 'Arabic', 'native_name' => 'العربية', 'slug' => 'ar', 'script' => 'Arab',
            'digits' => 'arab', 'is_active' => true, 'is_public' => true, 'auto_translate' => false, 'sort_order' => 40,
        ]);

        $this->assertSame('rtl', $arabic->direction);
        $this->assertSame('rtl', app(Languages::class)->direction('ar'));
        $this->get('/ar')->assertOk()->assertSee('dir="rtl"', false);
    }
}
