<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Models\Language;
use App\Models\NavigationMenuItem;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use App\Models\User;

/** The public /bn and /zh-cn pages (step 4). */
class TranslationDisplayTest extends TranslationTestCase
{
    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }

    private function makePublic(string $code): void
    {
        Language::query()->where('code', $code)->update(['is_public' => true]);
    }

    public function test_a_language_not_shown_yet_is_only_for_admins(): void
    {
        $this->get('/bn')->assertNotFound();
        $this->get('/zh-cn')->assertNotFound();

        $this->actingAs($this->admin())->get('/bn')
            ->assertOk()
            ->assertSee('<html lang="bn" dir="ltr" data-typo="tall">', false)
            ->assertSee('noindex', false)
            ->assertSee('is not shown to visitors yet')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_a_public_language_shows_published_translations_and_falls_back_to_english(): void
    {
        $this->makePublic('bn');
        $section = $this->faqSection();
        $translated = $this->faq($section, 'How fast do you reply?');
        $this->faq($section, 'Do you work abroad?');

        // The second question gets no Bangla, so it stays in English.
        Translation::query()->where('locale', 'bn')
            ->whereHas('source', fn ($q) => $q->where('source_key', '!=', (string) $translated->id)->where('source_type', 'home_section_item'))
            ->delete();

        $this->get('/bn')
            ->assertOk()
            ->assertDontSee('noindex', false)
            ->assertSee('[বাংলা ডেমো] How fast do you reply?')
            ->assertSee('Do you work abroad?')
            ->assertDontSee('[বাংলা ডেমো] Do you work abroad?');

        // The English page is unchanged.
        $this->get('/')->assertOk()->assertSee('How fast do you reply?')->assertDontSee('[বাংলা ডেমো]');
    }

    public function test_a_suggestion_waiting_for_review_is_not_shown_until_accepted(): void
    {
        $this->makePublic('bn');
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);

        // The old translation stays live while the new one waits for review.
        $this->get('/bn')->assertSee('[বাংলা ডেমো] How fast do you reply?')->assertDontSee('[বাংলা ডেমো] How quickly do you reply?');

        $suggestion = TranslationSuggestion::query()->pending()->where('locale', 'bn')->firstOrFail();
        $this->actingAs($this->admin())->withSession(['admin_last_activity_at' => now()->timestamp])
            ->post(route('translation-engine.decide', $suggestion), ['decision' => 'accept'])
            ->assertSessionHasNoErrors();

        $this->get('/bn')->assertSee('[বাংলা ডেমো] How quickly do you reply?');
    }

    public function test_menus_and_links_stay_in_the_chosen_language(): void
    {
        $this->makePublic('zh-CN');
        $link = NavigationMenuItem::query()->create(['label' => 'Our services', 'url' => '/#services', 'sort_order' => 99, 'is_active' => true]);

        $this->get('/zh-cn')
            ->assertOk()
            ->assertSee('<html lang="zh-Hans" dir="ltr" data-typo="cjk">', false)
            ->assertSee('[中文演示] Our services')
            ->assertSee('href="' . route('home.localized', ['locale' => 'zh-cn']) . '#services"', false)
            ->assertSee('href="' . route('home.localized', ['locale' => 'zh-cn']) . '#top"', false);

        $this->get('/')->assertSee('href="/#services"', false)->assertSee('Our services');
        $this->assertSame('Our services', $link->fresh()->label, 'nothing is saved');
    }

    public function test_the_language_menu_links_public_languages_and_shows_previews_to_admins(): void
    {
        $this->makePublic('bn');

        $this->get('/')
            ->assertSee('href="' . route('home.localized', ['locale' => 'bn']) . '"', false)
            ->assertSee('Coming soon')
            ->assertDontSee('href="' . route('home.localized', ['locale' => 'zh-cn']) . '"', false);

        $this->actingAs($this->admin())->get('/')
            ->assertSee('href="' . route('home.localized', ['locale' => 'zh-cn']) . '"', false)
            ->assertSee('Preview');
    }

    public function test_admin_can_show_a_language_on_the_website(): void
    {
        $language = Language::query()->where('code', 'bn')->firstOrFail();

        $this->actingAs($this->admin())->withSession(['admin_last_activity_at' => now()->timestamp])
            ->put(route('translation-engine.languages.update', $language), ['is_public' => '1'])
            ->assertSessionHasNoErrors();

        $language->refresh();
        $this->assertTrue($language->is_public);
        $this->assertTrue($language->auto_translate, 'the other switch is left alone');
        $this->get('/bn')->assertOk();
    }

    public function test_the_contact_form_returns_to_the_page_it_was_sent_from(): void
    {
        $this->makePublic('bn');

        $this->from(route('home.localized', ['locale' => 'bn']))
            ->post(route('contact.submit'), [])
            ->assertRedirect(route('home.localized', ['locale' => 'bn']) . '#contact');

        $this->from(route('home'))
            ->post(route('contact.submit'), [])
            ->assertRedirect(route('home') . '#contact');
    }
}
