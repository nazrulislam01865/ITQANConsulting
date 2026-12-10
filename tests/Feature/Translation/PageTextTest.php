<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Jobs\DispatchPendingTranslations;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\TranslationManager;
use Itqan\TranslationEngine\TranslationRegistry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/** The fixed wording of the page templates (config/ui_text.php): form labels, buttons, messages. */
class PageTextTest extends TranslationTestCase
{
    private function contactSection(): void
    {
        \App\Models\HomeSection::query()->create([
            'section_key' => 'landing_contact',
            'admin_title' => 'Contact',
            'title' => 'Talk to us',
            'sort_order' => 90,
            'is_active' => true,
        ]);
    }

    public function test_every_key_used_in_the_templates_exists(): void
    {
        $used = [];

        foreach (File::allFiles(resource_path('views/frontend')) as $file) {
            preg_match_all("/(?:@ui\\(|pageText\\()'([a-z_]+\\.[a-z_]+)'\\)/", $file->getContents(), $m);
            array_push($used, ...$m[1]);
        }
        preg_match_all("/'(contact\\.[a-z_]+)'/", File::get(app_path('Http/Controllers/Frontend/ContactSubmissionController.php')), $m);
        array_push($used, ...$m[1]);

        $this->assertGreaterThan(30, count(array_unique($used)));

        foreach (array_unique($used) as $key) {
            $this->assertIsArray(config('ui_text.' . $key), 'config/ui_text.php has no "' . $key . '"');
        }
    }

    public function test_the_wording_is_translated_and_shown_in_the_page_language(): void
    {
        $this->contactSection();
        Language::query()->whereIn('code', ['bn', 'zh-CN'])->update(['is_public' => true]);

        Artisan::call('translation:backfill');

        $source = TranslationSource::query()->where('source_type', TranslationRegistry::TYPE_PAGE_TEXT)->where('source_key', 'contact.name')->firstOrFail();
        $this->assertSame('Your name', $source->source_text);
        $this->assertSame('page_text', $source->group_key);
        $this->assertStringStartsWith('Page wording › ', $source->label);
        $this->assertTrue(Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->exists());

        $this->get('/bn')->assertOk()
            ->assertSee('[বাংলা ডেমো] Your name')
            ->assertSee('[বাংলা ডেমো] Skip to content')
            ->assertSee('aria-label="[বাংলা ডেমো] Back to top"', false);
        $this->get('/zh-cn')->assertOk()->assertSee('[中文演示] Work email');
        $this->get('/')->assertOk()->assertSee('Your name')->assertDontSee('[বাংলা ডেমো]');
    }

    public function test_english_shows_until_a_translation_exists(): void
    {
        $this->contactSection();
        Language::query()->where('code', 'bn')->update(['is_public' => true]);

        $this->get('/bn')->assertOk()->assertSee('Your name')->assertSee('Send an enquiry');
    }

    public function test_form_messages_show_in_the_visitors_language(): void
    {
        $this->contactSection();
        Language::query()->where('code', 'bn')->update(['is_public' => true]);
        Artisan::call('translation:backfill');

        $invalid = ['name' => '', 'email' => 'not-an-email', 'message' => ''];
        $valid = ['name' => 'Rafiq', 'email' => 'rafiq@example.com', 'message' => 'We need help with orders.'];

        // What the visitor sees (checked first: the session assertions below empty the messages).
        $this->from('/bn')->post(route('contact.submit'), $invalid)->assertRedirect(url('/bn') . '#contact');
        $this->get('/bn')
            ->assertSee('[বাংলা ডেমো] Please enter your name.')
            ->assertSee('[বাংলা ডেমো] Please enter a valid email address.')
            ->assertDontSee('contact.error_name');

        $this->from('/bn')->post(route('contact.submit'), $valid);
        $this->get('/bn')->assertSee('[বাংলা ডেমো] Thank you. Your message has been received.', false);

        // What is stored: keys, turned into words in the page's language.
        $this->from('/bn')->post(route('contact.submit'), $invalid)
            ->assertSessionHasErrors(['name' => 'contact.error_name', 'email' => 'contact.error_email', 'message' => 'contact.error_message']);
        $this->from('/bn')->post(route('contact.submit'), ['name' => str_repeat('a', 200)] + $valid)
            ->assertSessionHasErrors(['name' => 'contact.error_too_long']);
        $this->from('/bn')->post(route('contact.submit'), $valid)->assertSessionHas('status', 'contact.thanks');
    }

    public function test_the_schedule_picks_up_new_and_removed_wording(): void
    {
        config(['ui_text' => ['general' => ['menu' => ['Menu', 'Button that opens the menu on phones']]]]);
        (new DispatchPendingTranslations())->handle(app(TranslationManager::class));

        $menu = TranslationSource::query()->where('source_type', 'page_text')->where('source_key', 'general.menu')->firstOrFail();
        $this->assertTrue(Translation::query()->where('source_id', $menu->id)->where('locale', 'bn')->exists(), 'translated without running a command');

        config(['ui_text' => ['general' => ['menu' => ['Open menu', 'Button that opens the menu on phones']]]]);
        (new DispatchPendingTranslations())->handle(app(TranslationManager::class));
        $this->assertSame('Open menu', $menu->fresh()->source_text);
        $this->assertSame(2, $menu->fresh()->source_version);

        config(['ui_text' => []]);
        (new DispatchPendingTranslations())->handle(app(TranslationManager::class));
        $this->assertFalse($menu->fresh()->active, 'removed wording stops being translated');
    }
}
