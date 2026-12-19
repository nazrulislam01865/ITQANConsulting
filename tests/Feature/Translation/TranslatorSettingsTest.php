<?php

namespace Tests\Feature\Translation;

use Itqan\ApiGateway\Models\ApiSettingChange;
use Itqan\TranslationEngine\Models\TranslatorSetting;
use App\Models\User;
use Itqan\TranslationEngine\TranslatorSettings;

/** Admin > Translations > Translator: service, model, key and on/off chosen in the admin. */
class TranslatorSettingsTest extends TranslationTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        config(['translation.api.key' => 'env-key-1111', 'translation.api.model' => 'env-model', 'translation.driver' => 'openai']);
    }

    private function save(array $data)
    {
        return $this->actingAs($this->admin)->withSession(['admin_last_activity_at' => now()->timestamp])
            ->put(route('translation-engine.translator.connection'), array_merge([
                'making' => 'on', 'service' => 'openai', 'model' => 'gpt-6-luna',
            ], $data));
    }

    public function test_saved_choices_replace_env_values_and_the_key_is_stored_encrypted(): void
    {
        $this->save(['api_key' => 'sk-secret-abcd'])->assertSessionHasNoErrors();

        $this->assertSame('gpt-6-luna', config('translation.api.model'));
        $this->assertSame('sk-secret-abcd', config('translation.api.key'));
        $this->assertTrue(config('translation.enabled'));

        $raw = TranslatorSetting::query()->first()->getRawOriginal('api_key');
        $this->assertStringNotContainsString('sk-secret-abcd', $raw);

        // Next request / worker job: read back from the database.
        config(['translation.api.key' => 'env-key-1111', 'translation.api.model' => 'env-model']);
        TranslatorSettings::apply();
        $this->assertSame('sk-secret-abcd', config('translation.api.key'));
    }

    public function test_the_key_is_never_shown_or_written_to_the_history(): void
    {
        $this->save(['api_key' => 'sk-secret-abcd']);

        $page = $this->get(route('translation-engine.translator'))->assertOk();
        $page->assertDontSee('sk-secret-abcd')->assertSee('…abcd');

        $this->assertSame(0, ApiSettingChange::query()->where('old_value', 'like', '%secret%')->orWhere('new_value', 'like', '%secret%')->count());
        $this->assertTrue(ApiSettingChange::query()->where('field', 'api_key')->exists());
    }

    public function test_an_empty_key_keeps_the_saved_one(): void
    {
        $this->save(['api_key' => 'sk-secret-abcd']);
        $this->save(['api_key' => '', 'model' => 'other-model']);

        TranslatorSettings::apply();
        $this->assertSame('sk-secret-abcd', config('translation.api.key'));
        $this->assertSame('other-model', config('translation.api.model'));
    }

    public function test_turning_translation_off_is_applied(): void
    {
        $this->save(['making' => 'off']);

        $this->assertFalse(config('translation.enabled'));
    }

    public function test_another_service_needs_a_safe_https_address(): void
    {
        foreach (['http://api.example-ai.com/v1', 'https://10.0.0.5/v1', 'https://localhost/v1', 'nonsense'] as $bad) {
            $this->save(['service' => 'compatible', 'api_url' => $bad])->assertSessionHasErrors('api_url');
        }

        $this->assertSame(0, TranslatorSetting::query()->count());

        $this->save(['service' => 'compatible', 'api_url' => 'https://api.deepseek.com/v1/chat/completions'])->assertSessionHasNoErrors();

        $this->assertSame('https://api.deepseek.com/v1/chat/completions', config('translation.api.url'));
        $this->assertSame(['api.deepseek.com'], config('integrations.integrations.openai_translation.allowed_hosts'));
    }

    public function test_choosing_openai_pins_the_address_and_host(): void
    {
        $this->save(['service' => 'openai']);

        $this->assertSame(TranslatorSettings::OPENAI_URL, config('translation.api.url'));
        $this->assertSame(['api.openai.com'], config('integrations.integrations.openai_translation.allowed_hosts'));
    }

    public function test_changes_are_recorded_and_unchanged_saves_say_so(): void
    {
        $this->save([])->assertSessionHas('status');
        $this->assertTrue(ApiSettingChange::query()->where('field', 'model')->exists());

        $this->save([])->assertSessionHas('status', 'Nothing changed.');
    }

    public function test_the_page_still_opens_before_the_migration_has_run(): void
    {
        \Illuminate\Support\Facades\Schema::drop('translator_settings');

        $this->actingAs($this->admin)->withSession(['admin_last_activity_at' => now()->timestamp])
            ->get(route('translation-engine.translator'))->assertOk()->assertSee('From the server settings');

        $this->save(['api_key' => 'sk-secret-abcd'])->assertSessionHasErrors('translator');
    }

    public function test_only_admins_can_save(): void
    {
        $this->put(route('translation-engine.translator.connection'), ['making' => 'on', 'service' => 'openai'])->assertRedirect();
        $this->assertSame(0, TranslatorSetting::query()->count());
    }
}
