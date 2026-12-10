<?php

namespace Tests\Feature\Translation;

use App\Models\HomeSection;
use App\Models\User;

/**
 * Coming from a section (e.g. Our products) into the translation pages: the
 * way back, the left menu and the Review cards all show that section.
 */
class TranslationSectionContextTest extends TranslationTestCase
{
    private User $admin;
    private HomeSection $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        $this->section = $this->faqSection();
        $item = $this->faq($this->section, 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']); // a suggestion waits in Review
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin)->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    public function test_every_tab_keeps_the_way_back_to_the_section(): void
    {
        $editUrl = route('admin.home.sections.edit', $this->section);

        foreach (['translation-engine.index', 'translation-engine.review', 'translation-engine.list', 'translation-engine.glossary', 'translation-engine.memory', 'translation-engine.translator'] as $page) {
            $this->asAdmin()->get(route($page, ['group' => 'landing_faq']))->assertOk()
                ->assertSee('href="' . $editUrl . '"', false)
                ->assertSee('← Back to Questions (FAQ)', false)
                // The tabs carry the section on to the next page.
                ->assertSee('href="' . route('translation-engine.review', ['group' => 'landing_faq']) . '"', false);
        }

        // The chosen language goes along too.
        $this->asAdmin()->get(route('translation-engine.list', ['group' => 'landing_faq', 'locale' => 'zh-CN']))->assertOk()
            ->assertSee('href="' . e(route('translation-engine.review', ['group' => 'landing_faq', 'locale' => 'zh-CN'])) . '"', false);
    }

    public function test_the_left_menu_marks_the_section_while_on_its_translations(): void
    {
        $editUrl = route('admin.home.sections.edit', $this->section);

        $this->asAdmin()->get(route('translation-engine.review', ['group' => 'landing_faq']))->assertOk()
            ->assertSee('<a class="active" href="' . $editUrl . '"', false)
            ->assertSee('class="nav-parent active"', false);

        // Without a section, nothing in the Home page menu is marked.
        $this->asAdmin()->get(route('translation-engine.review'))->assertOk()
            ->assertDontSee('<a class="active" href="' . $editUrl . '"', false)
            ->assertDontSee('← Back to', false);
    }

    public function test_an_unknown_section_is_ignored(): void
    {
        $this->asAdmin()->get(route('translation-engine.review', ['group' => 'no_such_part']))->assertOk()
            ->assertDontSee('← Back to', false)
            ->assertDontSee('href="' . route('translation-engine.list', ['group' => 'no_such_part']) . '"', false);
    }

    public function test_each_review_card_says_which_section_it_is_from(): void
    {
        $this->asAdmin()->get(route('translation-engine.review', ['locale' => 'bn']))->assertOk()
            ->assertSee('Section: <strong>Questions (FAQ)</strong>', false)
            ->assertSee('Field: <strong>', false)
            ->assertSee('Edit the English in Questions (FAQ)')
            ->assertSee('href="' . route('admin.home.sections.edit', $this->section) . '?from=', false);
    }

    public function test_saving_english_says_what_happened_to_each_language(): void
    {
        $item = \App\Models\HomeSectionItem::query()->where('home_section_id', $this->section->id)->firstOrFail();
        \Illuminate\Support\Facades\Route::middleware(['web', \Itqan\TranslationEngine\Http\Middleware\ReportTranslationChanges::class])
            ->post('/__test/save-english', function () use ($item) {
                $item->update(['title' => request('title')]);

                return redirect()->route('admin.home.sections.edit', $this->section)->with('success', 'Section saved.');
            });

        // New English: both languages get a suggestion waiting for review, with a link there.
        $this->asAdmin()->post('/__test/save-english', ['title' => 'When do you reply?']);
        $this->asAdmin()->get(route('admin.home.sections.edit', $this->section))->assertOk()
            ->assertSee('English changed in 1 field. Translations:')
            ->assertSee('<strong>Bangla:</strong> <span>1 new translation is waiting for your review', false)
            ->assertSee('<strong>Chinese (Simplified):</strong> <span>1 new translation is waiting for your review', false)
            ->assertSee('href="' . e(route('translation-engine.review', ['locale' => 'bn', 'group' => 'landing_faq'])) . '">Review now', false);

        // Back to the published wording: both languages are simply up to date again.
        $this->asAdmin()->post('/__test/save-english', ['title' => 'How fast do you reply?']);
        $this->asAdmin()->get(route('admin.home.sections.edit', $this->section))->assertOk()
            ->assertSee('<strong>Bangla:</strong> <span>Up to date.</span>', false)
            ->assertSee('<strong>Chinese (Simplified):</strong> <span>Up to date.</span>', false)
            ->assertSee('href="" hidden', false);

        // Saving without changing the English adds no note.
        $this->asAdmin()->post('/__test/save-english', ['title' => 'How fast do you reply?']);
        $this->asAdmin()->get(route('admin.home.sections.edit', $this->section))->assertDontSee('English changed in');
    }

    public function test_the_english_edit_page_leads_back_to_the_review_the_admin_came_from(): void
    {
        $review = route('translation-engine.review', ['locale' => 'bn', 'page' => 1]);
        $edit = route('admin.home.sections.edit', $this->section);

        $this->asAdmin()->get($edit . '?' . http_build_query(['from' => $review]))->assertOk()
            ->assertSee('href="' . e($review) . '">← Back to Review', false);

        // Still there after a save sends the admin back to the same page.
        $this->asAdmin()->get($edit)->assertOk()->assertSee('← Back to Review', false);

        // Not on other pages, and gone once the admin is back in Translations.
        $this->asAdmin()->get(route('admin.header-menu.index'))->assertOk()->assertDontSee('← Back to Review', false);
        $this->asAdmin()->get($review)->assertOk();
        $this->asAdmin()->get($edit)->assertOk()->assertDontSee('← Back to Review', false);

        // Only addresses inside Translations are accepted.
        $this->asAdmin()->get($edit . '?' . http_build_query(['from' => 'https://evil.example/admin/translations']))->assertOk()
            ->assertDontSee('evil.example', false);
    }
}
