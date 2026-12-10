<?php

namespace Tests\Feature\Translation;

use App\Models\Insight;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSource;
use App\Models\User;
use Itqan\TranslationEngine\TranslationValidator;

/** Insights stories in Bangla and Chinese (/bn/insights, /zh-cn/insights). */
class InsightTranslationTest extends TranslationTestCase
{
    private function story(array $overrides = []): Insight
    {
        return Insight::query()->create(array_merge([
            'title' => 'Five lessons from 24 ERP projects',
            'slug' => 'five-lessons',
            'category' => 'Articles',
            'topic' => 'Delivery',
            'reading_minutes' => 6,
            'excerpt' => 'What we learned while rolling out business systems.',
            'body' => "Most projects start with a spreadsheet.\n\n## Start small\nPick one team first.",
            'is_active' => true,
            'published_on' => '2026-12-08',
        ], $overrides));
    }

    public function test_saving_a_story_queues_its_words_and_publishes_translations(): void
    {
        $story = $this->story();

        $fields = TranslationSource::query()->where('source_type', 'insight')->where('source_key', (string) $story->id)->pluck('field')->sort()->values()->all();
        $this->assertSame(['body', 'excerpt', 'title', 'topic'], $fields);

        $body = TranslationSource::query()->where('source_type', 'insight')->where('field', 'body')->firstOrFail();
        $this->assertSame("Most projects start with a spreadsheet.\n## Start small\nPick one team first.", $body->source_text, 'blank lines left out');
        $this->assertSame('insights', $body->group_key);

        $bn = Translation::query()->where('source_id', $body->id)->where('locale', 'bn')->firstOrFail();
        $this->assertStringContainsString("## [বাংলা ডেমো] Start small", $bn->value, 'heading keeps its mark');
    }

    public function test_hidden_stories_are_not_translated(): void
    {
        $story = $this->story(['is_active' => false]);

        $this->assertFalse(TranslationSource::query()->where('source_type', 'insight')->where('source_key', (string) $story->id)->where('active', true)->exists());
    }

    public function test_the_bangla_and_chinese_insights_pages(): void
    {
        $story = $this->story();

        // Not public yet: visitors get "not found", admins a preview.
        $this->get('/bn/insights')->assertNotFound();
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->get('/bn/insights')->assertOk()->assertSee('noindex', false);
        auth()->logout();

        Language::query()->whereIn('code', ['bn', 'zh-CN'])->update(['is_public' => true]);

        $this->get('/bn/insights')->assertOk()
            ->assertSee('<html lang="bn" dir="ltr" data-typo="tall">', false)
            ->assertSee('[বাংলা ডেমো] Five lessons from ২৪ ERP projects')
            ->assertSee('href="' . url('/bn/insights/five-lessons') . '"', false)
            ->assertSee('data-category="Articles"', false)
            ->assertSee('৬')
            ->assertSee('hreflang="zh-Hans" href="' . url('/zh-cn/insights') . '"', false);

        $this->get('/bn/insights/five-lessons')->assertOk()
            ->assertSee('<h2>[বাংলা ডেমো] Start small</h2>', false)
            ->assertSee('href="' . url('/bn/insights') . '"', false)
            // The language menu keeps the visitor on this story
            ->assertSee('href="' . url('/zh-cn/insights/five-lessons') . '"', false)
            ->assertSee('href="' . url('/insights/five-lessons') . '"', false);

        // Our own Insights link in the header stays in the same tab (only other websites open a new one).
        $this->get('/bn')->assertOk()
            ->assertSee('href="' . url('/bn/insights') . '"', false)
            ->assertDontSee('href="' . url('/bn/insights') . '" target="_blank"', false);

        $this->get('/zh-cn/insights/five-lessons')->assertOk()->assertSee('[中文演示] Five lessons from 24 ERP projects');

        // English unchanged
        $this->get('/insights/five-lessons')->assertOk()->assertSee('Five lessons from 24 ERP projects')->assertDontSee('[বাংলা ডেমো]');

        $story->update(['is_active' => false]);
        $this->get('/bn/insights/five-lessons')->assertNotFound();
        $this->get('/bn/insights/no-such-story')->assertNotFound();
    }

    public function test_dates_are_written_the_local_way(): void
    {
        $date = \Illuminate\Support\Carbon::parse('2026-12-08');

        $this->assertSame('8 Dec 2026', \App\Support\SiteLocale::date($date, 'en'));
        $this->assertSame('2026年12月8日', \App\Support\SiteLocale::date($date, 'zh-CN'));
        $this->assertSame('৮ ডিসেম্বর, ২০২৬', \App\Support\SiteLocale::date($date, 'bn'));
    }

    public function test_a_story_heading_must_stay_a_heading(): void
    {
        $validator = app(TranslationValidator::class);
        $source = "Intro line.\n## Start small";

        $this->assertSame([], $validator->problems($source, "ভূমিকা।\n## ছোট থেকে শুরু", 'lines', 'bn'));
        $this->assertNotSame([], $validator->problems($source, "ভূমিকা।\nছোট থেকে শুরু", 'lines', 'bn'));
        $this->assertNotSame([], $validator->problems($source, "## ভূমিকা।\n## ছোট থেকে শুরু", 'lines', 'bn'));
    }
}
