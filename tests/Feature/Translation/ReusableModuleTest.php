<?php

namespace Tests\Feature\Translation;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Itqan\TranslationEngine\Http\Middleware\SetUserLocale;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Support\Ui;
use Itqan\TranslationEngine\UserLocale;
use Tests\TestCase;

/** The pieces that let the engine be reused in another project. */
class ReusableModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_ui_t_builds_the_key_from_the_text_and_falls_back_to_it(): void
    {
        $this->assertSame('leave.apply_for_leave', Ui::key('leave', 'Apply for leave!'));
        $this->assertSame('Not in the config', Ui::t('nowhere', 'Not in the config'));
    }

    public function test_user_mode_sets_the_language_from_the_user_and_only_allows_shown_languages(): void
    {
        config(['translation.locale.mode' => 'user']);
        Language::query()->create(['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'is_active' => true, 'is_public' => false, 'sort_order' => 20]);
        app(Languages::class)->flush();

        $this->assertFalse(UserLocale::choosable('fr'));
        $this->assertTrue(UserLocale::choosable(Languages::source()));

        Language::query()->where('code', 'fr')->update(['is_public' => true]);
        app(Languages::class)->flush();
        $this->assertTrue(UserLocale::choosable('fr'));

        $user = new User();
        $user->setAttribute('locale', 'fr');
        $request = Request::create('/');
        $request->setUserResolver(fn () => $user);

        (new SetUserLocale())->handle($request, fn () => response('ok'));
        $this->assertSame('fr', app()->getLocale());

        $user->setAttribute('locale', 'xx');
        (new SetUserLocale())->handle($request, fn () => response('ok'));
        $this->assertSame(Languages::source(), app()->getLocale());
    }

    public function test_url_mode_leaves_the_language_alone(): void
    {
        config(['translation.locale.mode' => 'url']);
        app()->setLocale('de');

        (new SetUserLocale())->handle(Request::create('/'), fn () => response('ok'));

        $this->assertSame('de', app()->getLocale());
    }

    public function test_the_swap_script_reads_its_selectors_from_config(): void
    {
        config(['translation.admin.content_selector' => '.my-main', 'translation.admin.menu_selector' => null]);
        $html = view('translation-engine::admin.partials.swap')->render();

        $this->assertStringContainsString('".my-main"', $html);
        $this->assertStringContainsString("'.tr-content', '.content'", $html);
        $this->assertStringContainsString('const MENU = null', $html);
    }
}
