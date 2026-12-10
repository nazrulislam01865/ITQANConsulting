<?php

namespace Tests\Feature\Translation;

use App\Models\HomeSectionItem;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationRevision;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use App\Models\User;

class TranslationAdminTest extends TranslationTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin)->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    /** @return array{0:TranslationSource,1:TranslationSuggestion,2:TranslationSuggestion,3:HomeSectionItem} */
    private function changedFaq(): array
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);

        $source = $this->source($item);

        return [
            $source,
            TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail(),
            TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'zh-CN')->firstOrFail(),
            $item,
        ];
    }

    public function test_pages_need_an_admin(): void
    {
        $this->get(route('translation-engine.index'))->assertRedirect(route('admin.login'));
    }

    public function test_admin_pages_open(): void
    {
        [$source] = $this->changedFaq();

        $this->asAdmin()->get(route('translation-engine.index'))->assertOk()->assertSee('Bangla')->assertSee('Demo');
        $this->asAdmin()->get(route('translation-engine.list', ['locale' => 'bn', 'status' => 'pending']))->assertOk()->assertSee('How quickly do you reply?');
        $this->asAdmin()->get(route('translation-engine.review', ['locale' => 'zh-CN']))->assertOk()->assertSee('Accept &amp; replace', false)->assertSee('English content changed.');
        $this->asAdmin()->get(route('translation-engine.show', ['source' => $source, 'locale' => 'bn']))->assertOk()->assertSee('English before');
        $this->asAdmin()->get(route('translation-engine.memory'))->assertOk()->assertSee('[中文演示]');
    }

    public function test_translation_pages_link_back_to_the_section_being_edited(): void
    {
        [$source] = $this->changedFaq();
        $section = \App\Models\HomeSection::query()->where('section_key', 'landing_faq')->firstOrFail();
        $edit = route('admin.home.sections.edit', $section);

        $this->asAdmin()->get($edit)->assertSee(route('translation-engine.list', ['group' => 'landing_faq']), false);
        $this->asAdmin()->get(route('translation-engine.list', ['group' => 'landing_faq']))
            ->assertSee('href="' . $edit . '"', false)
            ->assertSee('Back to Questions (FAQ)');
        $this->asAdmin()->get(route('translation-engine.show', ['source' => $source, 'locale' => 'bn']))
            ->assertSee('href="' . $edit . '?from=', false);
        $this->asAdmin()->get(route('translation-engine.list', ['group' => 'header_menu']))
            ->assertSee('Back to Header menu');
    }

    public function test_accept_in_one_language_leaves_the_other_waiting(): void
    {
        [$source, $bn, $zh] = $this->changedFaq();

        $this->asAdmin()->post(route('translation-engine.decide', $bn), ['decision' => 'accept'])->assertSessionHasNoErrors()
            // The message says the other language still waits for this field.
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'Chinese (Simplified) still has a suggestion for this field waiting'));

        $live = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('[বাংলা ডেমো] How quickly do you reply?', $live->value);
        $this->assertSame(2, $live->revision);
        $this->assertNotNull(TranslationRevision::query()->where('translation_id', $live->id)->where('revision', 1)->value('archived_at'));

        $this->assertSame(TranslationSuggestion::PENDING, $zh->fresh()->status);
        $this->assertSame('[中文演示] How fast do you reply?', Translation::query()->where('source_id', $source->id)->where('locale', 'zh-CN')->value('value'));
    }

    public function test_edit_and_replace_publishes_the_admins_text(): void
    {
        [$source, $bn] = $this->changedFaq();

        $this->asAdmin()->post(route('translation-engine.decide', $bn), ['decision' => 'edit', 'value' => 'আপনারা কত দ্রুত উত্তর দেন?'])->assertSessionHasNoErrors();

        $live = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('আপনারা কত দ্রুত উত্তর দেন?', $live->value);
        $this->assertSame('manual', $live->origin);
        $this->assertSame(TranslationSuggestion::EDITED, $bn->fresh()->status);
    }

    public function test_keep_existing_closes_the_suggestion_and_does_not_make_it_again(): void
    {
        [$source, $bn] = $this->changedFaq();
        $calls = count($this->provider->texts);

        $this->asAdmin()->post(route('translation-engine.decide', $bn), ['decision' => 'keep'])->assertSessionHasNoErrors();

        $this->assertSame(TranslationSuggestion::REJECTED, $bn->fresh()->status);
        $live = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('[বাংলা ডেমো] How fast do you reply?', $live->value);
        $this->assertTrue($live->isCurrentFor($source->fresh()));

        $this->artisan('translation:backfill')->assertSuccessful();
        $this->assertNotContains('bn:How quickly do you reply?', array_slice($this->provider->texts, $calls));
        $this->assertSame(0, TranslationSuggestion::query()->pending()->where('locale', 'bn')->count());
    }

    public function test_a_suggestion_for_old_english_cannot_be_accepted(): void
    {
        [$source, $bn, , $item] = $this->changedFaq();
        $item->update(['title' => 'When will you reply?']);

        $this->asAdmin()->post(route('translation-engine.decide', $bn), ['decision' => 'accept'])->assertSessionHasErrors('translation');

        $this->assertSame(TranslationSuggestion::SUPERSEDED, $bn->fresh()->status);
        $this->assertSame('[বাংলা ডেমো] How fast do you reply?', Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->value('value'));
    }

    public function test_manual_edit_is_protected_and_history_can_be_restored(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);

        $this->asAdmin()->put(route('translation-engine.update', [$source, 'bn']), ['value' => 'আপনারা কত দ্রুত উত্তর দেন?', 'revision' => 1])->assertSessionHasNoErrors();
        // A second admin still looking at revision 1 is stopped.
        $this->asAdmin()->put(route('translation-engine.update', [$source, 'bn']), ['value' => 'অন্য লেখা', 'revision' => 1])->assertSessionHasErrors('translation');

        $live = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('আপনারা কত দ্রুত উত্তর দেন?', $live->value);

        $first = TranslationRevision::query()->where('translation_id', $live->id)->where('revision', 1)->firstOrFail();
        $this->asAdmin()->post(route('translation-engine.restore', $first))->assertSessionHasNoErrors();

        $live->refresh();
        $this->assertSame('[বাংলা ডেমো] How fast do you reply?', $live->value);
        $this->assertSame(3, $live->revision);
    }

    public function test_a_manual_edit_must_keep_the_line_structure(): void
    {
        $section = $this->faqSection();
        $section->update(['settings' => []]);
        $item = $this->faq($section, 'Question');
        $source = $this->source($item, 'text');

        $this->asAdmin()->put(route('translation-engine.update', [$source, 'bn']), ['value' => '', 'revision' => 1])->assertSessionHasErrors('value');
        $this->asAdmin()->put(route('translation-engine.update', [$source, 'bn']), ['value' => '<script>x</script>', 'revision' => 1])->assertSessionHasErrors('translation');
    }

    public function test_fresh_translation_becomes_a_suggestion_not_a_replacement(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);
        $this->asAdmin()->put(route('translation-engine.update', [$source, 'bn']), ['value' => 'হাতে লেখা', 'revision' => 1]);
        $calls = $this->provider->calls;

        $this->asAdmin()->post(route('translation-engine.regenerate', [$source, 'bn']))->assertSessionHasNoErrors();

        $this->assertSame($calls + 1, $this->provider->calls, 'memory is skipped on purpose');
        $this->assertSame('হাতে লেখা', Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->value('value'));
        $this->assertSame(1, TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'bn')->count());

        // The English did not change, so the review card must not say it did.
        $this->asAdmin()->get(route('translation-engine.review', ['locale' => 'bn']))->assertOk()
            ->assertSee('A new Bangla translation is ready.')
            ->assertDontSee('English content changed.');
    }
}
