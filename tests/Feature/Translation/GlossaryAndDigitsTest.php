<?php

namespace Tests\Feature\Translation;

use Itqan\ApiGateway\Models\ApiSettingChange;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationGlossaryTerm;
use Itqan\TranslationEngine\Models\TranslationMemory;
use Itqan\TranslationEngine\Models\TranslationRequest;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use App\Models\User;
use Itqan\TranslationEngine\Support\LocalDigits;

/** Bangla digits on the Bangla pages, and the glossary of words never translated. */
class GlossaryAndDigitsTest extends TranslationTestCase
{
    private function asAdmin(): static
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        return $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    public function test_bangla_digits_leave_links_codes_and_tags_alone(): void
    {
        $this->assertSame('২৪ ঘণ্টা, ৯০,০০০+ ও ৩.৫%', LocalDigits::apply('24 ঘণ্টা, 90,000+ ও 3.5%', 'bn'));
        $this->assertSame('© ২০২৬ ITQAN', LocalDigits::apply('© 2026 ITQAN', 'bn'));
        $this->assertSame('B2B, ISO9001, Web3, 4K', LocalDigits::apply('B2B, ISO9001, Web3, 4K', 'bn'));
        $this->assertSame('<span class="x2">১</span> https://example.com/page2 info2@itqan.com www.site1.com',
            LocalDigits::apply('<span class="x2">1</span> https://example.com/page2 info2@itqan.com www.site1.com', 'bn'));
        $this->assertSame('24 小时', LocalDigits::apply('24 小时', 'zh-CN'), 'Chinese keeps 0-9');
        $this->assertSame('267+', LocalDigits::toLatin('২৬৭+'));
    }

    public function test_the_bangla_page_shows_bangla_digits_and_english_stays_the_same(): void
    {
        Language::query()->where('code', 'bn')->update(['is_public' => true]);
        $section = $this->faqSection();
        $this->faq($section, 'Do you reply within 24 hours?');
        $this->faq($section, '2026'); // only a number: never sent to the translator

        $this->get('/bn')->assertOk()
            ->assertSee('[বাংলা ডেমো] Do you reply within ২৪ hours?')
            ->assertSee('২০২৬')
            ->assertDontSee('within 24 hours');

        $this->get('/')->assertOk()->assertSee('Do you reply within 24 hours?')->assertDontSee('২৪');
        $this->get('/zh-cn')->assertNotFound();
        Language::query()->where('code', 'zh-CN')->update(['is_public' => true]);
        $this->get('/zh-cn')->assertOk()->assertSee('[中文演示] Do you reply within 24 hours?');
    }

    public function test_the_glossary_is_sent_and_a_translation_that_changes_a_word_is_rejected(): void
    {
        TranslationGlossaryTerm::query()->create(['term' => 'Fleetman PLUS']);
        $this->provider->rewrite = fn (string $text) => str_replace('Fleetman PLUS', 'ফ্লিটম্যান প্লাস', $text);

        $item = $this->faq($this->faqSection(), 'What is Fleetman PLUS for?');
        $source = $this->source($item);

        $this->assertContains('Fleetman PLUS', $this->provider->contexts[0]['glossary']);
        $this->assertFalse(Translation::query()->where('source_id', $source->id)->exists());

        $failed = TranslationRequest::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame(TranslationRequest::FAILED, $failed->status);
        $this->assertSame('rejected', $failed->error_category);
        $this->assertStringContainsString('glossary word "Fleetman PLUS"', $failed->error);
    }

    public function test_a_name_from_the_glossary_may_stay_in_english(): void
    {
        TranslationGlossaryTerm::query()->create(['term' => 'pmwaypoint']);
        $this->provider->rewrite = fn (string $text) => trim(preg_replace('/^\[[^\]]+\]/u', '', $text));

        $item = $this->faq($this->faqSection(), 'pmwaypoint');

        $this->assertSame('pmwaypoint', Translation::query()->where('source_id', $this->source($item)->id)->where('locale', 'bn')->value('value'));
    }

    public function test_saved_memory_that_changes_a_glossary_word_is_not_reused(): void
    {
        $section = $this->faqSection();
        $item = $this->faq($section, 'Ask about Fleetman PLUS');
        $source = $this->source($item);
        $memory = TranslationMemory::query()->where('source_hash', $source->source_hash)->where('target_locale', 'bn')->firstOrFail();
        $memory->update(['value' => '[বাংলা ডেমো] ফ্লিটম্যান প্লাস সম্পর্কে জানুন']);
        TranslationGlossaryTerm::query()->create(['term' => 'Fleetman PLUS']);
        $calls = $this->provider->calls;

        // The same English elsewhere would normally reuse the memory for free.
        $this->faq($section, 'Ask about Fleetman PLUS');

        $this->assertGreaterThan($calls, $this->provider->calls, 'translated again');
        $this->assertStringContainsString('Fleetman PLUS', $memory->fresh()->value, 'the memory entry is corrected');
    }

    public function test_admins_manage_the_glossary_and_translate_broken_texts_again(): void
    {
        $item = $this->faq($this->faqSection(), 'Try Fleetman PLUS today');
        $source = $this->source($item);
        Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->update(['value' => '[বাংলা ডেমো] আজই ফ্লিটম্যান প্লাস ব্যবহার করুন']);

        $this->get(route('translation-engine.glossary'))->assertRedirect();

        $this->asAdmin()->get(route('translation-engine.glossary'))->assertOk()->assertSee('Glossary.')->assertSee('ITQAN Consulting');

        $this->asAdmin()->post(route('translation-engine.glossary.store'), ['term' => '  Fleetman PLUS ', 'note' => 'Our product'])
            ->assertRedirect()
            ->assertSessionHas('status', fn (string $s) => str_contains($s, '1 published translation change it'));
        $term = TranslationGlossaryTerm::query()->where('term', 'Fleetman PLUS')->firstOrFail();
        $this->assertTrue(ApiSettingChange::query()->where('field', 'glossary')->where('new_value', 'Fleetman PLUS')->exists());

        // The page (sent along) lists the taken words, so the browser can warn while typing.
        $this->asAdmin()->get(route('translation-engine.glossary'))->assertOk()->assertSee('data-terms', false)->assertSee('fleetman plus', false);

        // A taken word is explained under the field, not in the box at the top of the page.
        $this->asAdmin()->from(route('translation-engine.glossary'))
            ->followingRedirects()
            ->post(route('translation-engine.glossary.store'), ['term' => 'fleetman plus'])
            ->assertOk()
            ->assertSee('id="gl-term-msg"', false)
            ->assertSee('is already in the glossary.')
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('Please fix the highlighted issues.');

        $this->asAdmin()->get(route('translation-engine.glossary'))->assertOk()
            ->assertSee('1 translation changes it')
            ->assertSee('Translate again')
            ->assertSee('All keep it');
        $broken = app(\Itqan\TranslationEngine\TranslationGlossary::class)->brokenTranslations();
        $this->assertCount(1, $broken['Fleetman PLUS']);
        $this->assertCount(0, $broken['ITQAN'], 'each word has its own list');

        $this->asAdmin()->post(route('translation-engine.glossary.retranslate', $term))->assertRedirect();
        $suggestion = TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertStringContainsString('Fleetman PLUS', $suggestion->value);

        $this->asAdmin()->delete(route('translation-engine.glossary.destroy', $term))->assertRedirect();
        $this->assertFalse(TranslationGlossaryTerm::query()->whereKey($term->id)->exists());
        $this->assertTrue(ApiSettingChange::query()->where('field', 'glossary')->where('old_value', 'Fleetman PLUS')->whereNull('new_value')->exists());
    }
}
