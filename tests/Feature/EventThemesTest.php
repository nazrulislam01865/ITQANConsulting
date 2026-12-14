<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Itqan\EventThemes\Areas;
use Itqan\EventThemes\Contrast;
use Itqan\EventThemes\CssGenerator;
use Itqan\EventThemes\Motion;
use Itqan\EventThemes\Models\ThemeEvent;
use Itqan\EventThemes\Models\ThemePreset;
use Itqan\EventThemes\Models\ThemeSetting;
use Itqan\EventThemes\PresetLoader;
use Itqan\EventThemes\ThemeResolver;
use Itqan\EventThemes\ThemeValues;
use Tests\TestCase;

/** Event themes (packages/event-themes) and how this website uses them. */
class EventThemesTest extends TestCase
{
    use RefreshDatabase;

    private function admin()
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => true]))
            ->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    /** An event in Asia/Dhaka time ("2027-02-08 18:00"). */
    private function event(string $start, string $end, array $attributes = []): ThemeEvent
    {
        return ThemeEvent::query()->create(array_merge([
            'name' => 'Ramadan 2027',
            'slug' => 'ramadan-2027',
            'starts_at' => CarbonImmutable::parse($start, 'Asia/Dhaka'),
            'ends_at' => CarbonImmutable::parse($end, 'Asia/Dhaka'),
            'is_enabled' => true,
            'message' => 'Ramadan Mubarak',
            'bar_dismissible' => true,
        ], $attributes));
    }

    private function live(): ?ThemeEvent
    {
        $resolver = app(ThemeResolver::class);
        $resolver->forget();

        return $resolver->live();
    }

    public function test_times_are_typed_in_dhaka_time_and_stored_in_utc(): void
    {
        $event = $this->event('2027-02-08 00:30', '2027-03-10 00:00');

        // 00:30 in Dhaka (UTC+6) is 18:30 the day before in UTC, also near midnight.
        $this->assertSame('2027-02-07 18:30:00', $event->getRawOriginal('starts_at'));
        $this->assertSame('2027-02-08 00:30', $event->fresh()->localStart()->format('Y-m-d H:i'));
    }

    public function test_the_event_shows_from_its_start_minute_until_its_end(): void
    {
        $this->event('2027-02-08 18:00', '2027-03-10 06:00');

        $this->travelTo(CarbonImmutable::parse('2027-02-08 17:59:59', 'Asia/Dhaka'));
        $this->assertNull($this->live());

        $this->travelTo(CarbonImmutable::parse('2027-02-08 18:00:00', 'Asia/Dhaka'));
        $this->assertSame('Ramadan 2027', $this->live()?->name);

        $this->travelTo(CarbonImmutable::parse('2027-03-10 05:59:59', 'Asia/Dhaka'));
        $this->assertNotNull($this->live());

        $this->travelTo(CarbonImmutable::parse('2027-03-10 06:00:00', 'Asia/Dhaka'));
        $this->assertNull($this->live());
    }

    public function test_the_remembered_answer_never_outlives_the_next_start(): void
    {
        $this->event('2027-02-08 18:00', '2027-03-10 06:00');
        $resolver = app(ThemeResolver::class);

        $this->travelTo(CarbonImmutable::parse('2027-02-08 17:59:30', 'Asia/Dhaka'));
        $resolver->forget();
        $this->assertNull($resolver->live());

        // 40 seconds later the start has passed: the remembered "none" is not used.
        $this->travelTo(CarbonImmutable::parse('2027-02-08 18:00:10', 'Asia/Dhaka'));
        $this->assertNotNull(app(ThemeResolver::class)->live());
    }

    public function test_a_switched_off_or_paused_event_does_not_show(): void
    {
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['is_enabled' => false]);
        $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00', 'Asia/Dhaka'));
        $this->assertNull($this->live());

        $event->update(['is_enabled' => true]);
        $this->assertNotNull($this->live());

        ThemeSetting::put('paused', '1');
        $this->assertNull($this->live());

        ThemeSetting::put('paused', '0');
        config(['event-themes.enabled' => false]);
        $this->assertNull($this->live());
    }

    public function test_the_later_starting_event_wins_if_two_overlap(): void
    {
        $this->event('2027-02-08 18:00', '2027-03-10 06:00');
        $this->event('2027-02-20 00:00', '2027-02-22 00:00', ['name' => 'Launch week', 'slug' => 'launch-week']);

        $this->travelTo(CarbonImmutable::parse('2027-02-21 12:00', 'Asia/Dhaka'));
        $this->assertSame('Launch week', $this->live()?->name);
    }

    public function test_saving_an_overlapping_event_is_refused_and_names_the_other(): void
    {
        $this->event('2027-02-08 18:00', '2027-03-10 06:00');

        $this->admin()->post(route('event-themes.events.store'), [
            'name' => 'Eid 2027',
            'starts_at' => '2027-03-09T18:00',
            'ends_at' => '2027-03-12T23:59',
            'is_enabled' => '1',
        ])->assertSessionHasErrors('starts_at');

        $this->assertSame(1, ThemeEvent::query()->count());
        $this->assertStringContainsString('Ramadan 2027', session('errors')->first('starts_at'));

        // Switched off, it can be saved and kept for later.
        $this->admin()->post(route('event-themes.events.store'), [
            'name' => 'Eid 2027',
            'starts_at' => '2027-03-09T18:00',
            'ends_at' => '2027-03-12T23:59',
        ])->assertSessionHasNoErrors();
    }

    public function test_an_empty_value_falls_back_to_the_preset_then_the_normal_design(): void
    {
        $preset = ThemePreset::query()->create(['key' => 'ramadan', 'name' => 'Ramadan', 'values' => ['colors' => ['header' => ['background' => '#0c2927', 'link' => '#ffffff']]]]);
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['preset_id' => $preset->id, 'values' => ['colors' => ['header' => ['link' => '#f3cb83']]]]);
        $values = ThemeValues::for($event->load('preset'));

        $this->assertSame('#f3cb83', $values->color('header', 'link'));        // the event's own
        $this->assertSame('#0c2927', $values->color('header', 'background'));  // the preset's
        $this->assertNull($values->color('header', 'hover'));                   // the normal design

        $css = app(CssGenerator::class)->generate($event);
        $this->assertStringContainsString(':where(html[data-event-theme]) .header, :where(html[data-event-theme]) .lang-list', $css);
        $this->assertStringContainsString('background: #0c2927;', $css);
        $this->assertStringContainsString('--ev-header-link: #f3cb83;', $css);
        $this->assertStringNotContainsString('--ev-header-hover', $css);
    }

    public function test_the_home_page_shows_the_live_event_and_nothing_otherwise(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-event-theme', false)->assertDontSee('event-themes/1.css', false);

        $preset = ThemePreset::query()->create(['key' => 'ramadan', 'name' => 'Ramadan', 'values' => ['colors' => ['bar' => ['background' => '#3a2b1b']]]]);
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['preset_id' => $preset->id, 'link_url' => '/#contact', 'link_label' => 'Talk to us']);
        $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00', 'Asia/Dhaka'));
        app(ThemeResolver::class)->forget();

        $page = $this->get('/')->assertOk();
        $page->assertSee('data-event-theme="ramadan-2027" data-event-bar', false);
        $page->assertSee(route('event-themes.css', ['event' => $event->id, 'v' => $event->fresh()->version()]), false);
        $page->assertSee('Ramadan Mubarak');
        $page->assertSee('Talk to us');

        $css = $this->get(route('event-themes.css', ['event' => $event->id, 'v' => $event->fresh()->version()]));
        $css->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $this->assertStringContainsString('immutable', (string) $css->headers->get('Cache-Control'));
        $this->assertStringContainsString('--ev-bar-background: #3a2b1b;', $css->getContent());

        // Turned off in the admin: the normal design on the next page load.
        $this->admin()->post(route('event-themes.events.toggle', $event))->assertRedirect();
        $this->get('/')->assertDontSee('data-event-theme', false);
    }

    public function test_preview_shows_the_event_to_the_admin_only_and_is_never_cached(): void
    {
        $event = $this->event('2030-02-08 18:00', '2030-03-10 06:00', ['is_enabled' => false]);

        $this->admin()->get(route('event-themes.events.preview', $event))->assertOk()->assertSee('<iframe', false);
        $page = $this->get('/');
        $page->assertSee('data-event-theme="ramadan-2027"', false)->assertSee('Leave preview');
        $this->assertStringContainsString('no-store', (string) $page->headers->get('Cache-Control'));

        $this->post(route('event-themes.preview.stop'))->assertRedirect();
        $this->get('/')->assertDontSee('data-event-theme', false);

        // A visitor never sees it.
        $this->flushSession();
        auth()->logout();
        $this->get('/')->assertDontSee('data-event-theme', false);
    }

    public function test_images_must_have_the_slot_shape_and_a_missing_file_falls_back(): void
    {
        Storage::fake('public');
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['is_enabled' => false]);
        $form = fn (array $extra) => array_merge([
            'name' => 'Ramadan 2027',
            'starts_at' => '2027-02-08T18:00',
            'ends_at' => '2027-03-10T06:00',
        ], $extra);

        $this->admin()->put(route('event-themes.events.update', $event), $form([
            'images' => ['hero' => ['desktop' => UploadedFile::fake()->image('square.jpg', 800, 800)]],
        ]))->assertSessionHasErrors('images.hero.desktop');

        $this->admin()->put(route('event-themes.events.update', $event), $form([
            'images' => ['hero' => ['desktop' => UploadedFile::fake()->image('wide.jpg', 1920, 1080)]],
            'settings' => ['hero' => ['desktop_focus' => '70% 40%', 'strength' => '55']],
        ]))->assertSessionHasNoErrors();

        $event->refresh();
        $path = $event->values['images']['hero']['desktop'];
        Storage::disk('public')->assertExists($path);
        $this->assertSame('70% 40%', ThemeValues::for($event)->focus('hero', 'desktop'));
        $this->assertNotNull(ThemeValues::for($event)->imageUrl('hero', 'desktop'));

        $css = app(CssGenerator::class)->generate($event);
        $this->assertStringContainsString('--ev-hero-strength-pct: 55%;', $css);
        $this->assertStringContainsString('--ev-hero-desktop-focus: 70% 40%;', $css);

        Storage::disk('public')->delete($path);
        $this->assertNull(ThemeValues::for($event->fresh())->imageUrl('hero', 'desktop'));
    }

    public function test_an_event_can_have_its_own_banner_under_the_header(): void
    {
        Storage::fake('public');
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['link_url' => '/#contact', 'link_label' => 'Book a call']);
        $form = fn (array $extra) => array_merge([
            'name' => 'Ramadan 2027',
            'starts_at' => '2027-02-08T18:00',
            'ends_at' => '2027-03-10T06:00',
            'is_enabled' => '1',
        ], $extra);

        $this->travelTo(CarbonImmutable::parse('2027-02-09 12:00', 'Asia/Dhaka'));
        $this->live();
        $this->get('/')->assertDontSee('data-event-banner', false);

        // Only the banner's shape is accepted: 1920 × 480 on desktop.
        $this->admin()->put(route('event-themes.events.update', $event), $form([
            'images' => ['banner' => ['desktop' => UploadedFile::fake()->image('square.jpg', 800, 800)]],
        ]))->assertSessionHasErrors('images.banner.desktop');

        $this->admin()->put(route('event-themes.events.update', $event), $form([
            'images' => ['banner' => [
                'desktop' => UploadedFile::fake()->image('wide.jpg', 1920, 480),
                'mobile' => UploadedFile::fake()->image('phone.jpg', 900, 600),
            ]],
        ]))->assertSessionHasNoErrors();

        $this->live();
        $this->get('/')
            ->assertSee('data-event-banner', false)
            ->assertSee('<source media="(max-width: 700px)"', false)
            ->assertSee('href="/#contact"', false);
    }

    public function test_a_section_background_image_fills_the_whole_section_and_has_its_own_strength(): void
    {
        Storage::fake('public');
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['is_enabled' => false]);

        $this->admin()->put(route('event-themes.events.update', $event), [
            'name' => 'Ramadan 2027',
            'starts_at' => '2027-02-08T18:00',
            'ends_at' => '2027-03-10T06:00',
            'images' => ['services' => ['background' => UploadedFile::fake()->image('services.jpg', 1920, 1080)]],
            'settings' => ['services' => ['background_strength' => '60', 'background_focus' => '40% 60%']],
        ])->assertSessionHasNoErrors();

        $css = app(CssGenerator::class)->generate($event->refresh());

        $this->assertStringContainsString('#services::after', $css);
        $this->assertStringContainsString('40% 60% / cover no-repeat; opacity: 0.6;', $css);

        // The three sections of the request each take a background image; nothing else does.
        foreach (['services', 'work', 'about'] as $area) {
            $this->assertNotEmpty(array_filter(app(Areas::class)->find($area)['images'], fn ($image) => ! empty($image['cover'])), $area);
        }
    }

    public function test_the_header_logo_zoom_and_the_reading_progress_bar_are_gone(): void
    {
        $effects = array_keys(app(Motion::class)->effects());

        $this->assertNotContains('logo_grow', $effects);
        $this->assertNotContains('reading_bar', $effects);

        $css = (string) (app(Motion::class)->sheet()['css'] ?? '');
        $this->assertStringNotContainsString('event-themes-progress', $css);
        $this->assertStringNotContainsString('.brand-with-pronunciation .brand', $css);
    }

    public function test_unreadable_colours_need_a_confirmation_before_switching_on(): void
    {
        $data = [
            'name' => 'Pale event',
            'starts_at' => '2027-05-01T00:00',
            'ends_at' => '2027-05-03T00:00',
            'is_enabled' => '1',
            'colors' => ['button' => ['fill' => '#ffffff', 'text' => '#eeeeee']],
        ];

        $this->admin()->post(route('event-themes.events.store'), $data)->assertSessionHasErrors('confirm_contrast');
        $this->assertSame(0, ThemeEvent::query()->count());

        $this->admin()->post(route('event-themes.events.store'), $data + ['confirm_contrast' => '1'])->assertSessionHasNoErrors();
        $this->assertNotNull(ThemeEvent::query()->first()->contrast_confirmed_at);

        $this->assertSame(21.0, Contrast::ratio('#000000', '#ffffff'));
    }

    public function test_the_ready_made_presets_load_with_readable_colours(): void
    {
        $result = app(PresetLoader::class)->load();
        $this->assertSame(4, $result['added']);
        $this->assertSame(0, app(PresetLoader::class)->load()['added']);

        foreach (ThemePreset::all() as $preset) {
            $this->assertSame([], app(Contrast::class)->problems($preset), $preset->name . ' preset has hard-to-read colours');
        }
    }

    public function test_an_event_blocked_by_another_waits_and_switches_on_when_that_one_is_turned_off(): void
    {
        $blocking = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['name' => 'Ramadan 2027']);
        $waiting = $this->event('2027-02-20 18:00', '2027-03-20 06:00', ['name' => 'Eid 2027', 'slug' => 'eid-2027', 'is_enabled' => false]);

        // Blocked: a warning with a link to the event that is on.
        $this->admin()->post(route('event-themes.events.toggle', $waiting))
            ->assertSessionHas('event_error')
            ->assertSessionHas('event_link', fn ($link) => str_contains($link['url'], '#event-' . $blocking->id));
        $this->assertFalse($waiting->fresh()->is_enabled);

        $this->admin()->get(route('event-themes.events.index'))->assertSee('will switch on by itself')->assertSee('id="event-' . $waiting->id . '"', false);

        // Turning the blocking one off switches the waiting one on.
        $this->admin()->post(route('event-themes.events.toggle', $blocking))->assertSessionHas('event_status');
        $this->assertFalse($blocking->fresh()->is_enabled);
        $this->assertTrue($waiting->fresh()->is_enabled);
    }

    public function test_the_admin_screens_open(): void
    {
        app(PresetLoader::class)->load();
        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['preset_id' => ThemePreset::query()->value('id')]);

        $this->admin()->get(route('event-themes.events.index'))->assertOk()->assertSee('Ramadan 2027');
        $this->admin()->get(route('event-themes.events.create', ['preset' => $event->preset_id]))->assertOk()->assertSee('Greeting bar');
        $this->admin()->get(route('event-themes.events.edit', $event))->assertOk()->assertSee('Hero banner')->assertSee('Footer');
        $this->admin()->get(route('event-themes.presets.index'))->assertOk()->assertSee('Eid-ul-Fitr');
        $this->admin()->get(route('event-themes.settings'))->assertOk();

        // Visitors are sent to the login page.
        auth()->logout();
        $this->get(route('event-themes.events.index'))->assertRedirect();
    }


    public function test_motion_is_on_by_default_and_the_admin_can_switch_effects_off(): void
    {
        $page = $this->get('/')->assertOk();
        $page->assertSee('/event-themes/motion.css?v=', false);

        $css = $this->get(route('event-themes.motion-css'));
        $css->assertOk()->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        $sheet = $css->getContent();
        // Inside the reduced-motion media query, with the scroll effects behind @supports.
        $this->assertStringStartsWith('/* Motion', $sheet);
        $this->assertStringContainsString('@media (prefers-reduced-motion: no-preference)', $sheet);
        $this->assertStringContainsString('@supports (animation-timeline: view())', $sheet);
        $this->assertStringContainsString('.footer-column a:hover, .footer-bottom a:hover', $sheet);
        // Off by default in the config: the slide, so it is not in the sheet.
        $this->assertStringNotContainsString('translate: 5px 0', $sheet);

        $this->admin()->put(route('event-themes.motion.update'), ['effects' => ['footer_link_slide'], 'speed' => 'slow', 'festive_density' => 'normal'])->assertRedirect();

        $sheet = $this->get(route('event-themes.motion-css'))->getContent();
        $this->assertStringContainsString('translate: 5px 0', $sheet);
        $this->assertStringContainsString('--motion-speed: .55s', $sheet);
        $this->assertStringNotContainsString('event-themes-reveal', $sheet);

        // Everything off: no stylesheet and no link on the page.
        $this->admin()->put(route('event-themes.motion.update'), ['speed' => 'normal', 'festive_density' => 'normal'])->assertRedirect();
        $this->get(route('event-themes.motion-css'))->assertNotFound();
        $this->get('/')->assertDontSee('motion.css', false);

        $this->admin()->get(route('event-themes.motion'))->assertOk()->assertSee('Footer columns rise into view');
    }

    public function test_a_festive_effect_shows_during_its_event_and_the_admin_can_turn_it_off(): void
    {
        app(PresetLoader::class)->load();
        $preset = ThemePreset::query()->where('key', 'eid-ul-fitr')->firstOrFail();
        $this->assertSame('sparkles', $preset->values['ambient']);

        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['preset_id' => $preset->id]);
        $this->travelTo(CarbonImmutable::parse('2027-02-20 12:00', 'Asia/Dhaka'));
        app(ThemeResolver::class)->forget();

        // The event takes the preset's effect; the page loads the script and gives it the settings.
        $page = $this->get('/')->assertOk();
        $page->assertSee('data-event-ambient="', false)->assertSee('event-themes/ambient.js', false);
        $page->assertSee('&quot;shape&quot;:&quot;sparkle&quot;', false);
        $this->get(route('event-themes.ambient-js', ['v' => 'x']))->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=UTF-8');
        $this->assertStringContainsString('prefers-reduced-motion', file_get_contents(Motion::ambientScript()), 'the script must respect reduced motion');

        // The event can switch the preset's effect off with "none", and back to the preset's with "".
        $event->values = ['ambient' => 'none'];
        $event->save();
        app(ThemeResolver::class)->forget();
        $this->get('/')->assertDontSee('data-event-ambient', false);

        $event->values = ['ambient' => ''];
        $event->save();
        app(ThemeResolver::class)->forget();
        $this->get('/')->assertSee('data-event-ambient', false);

        // The admin switches festive effects off for the whole site.
        $this->admin()->put(route('event-themes.motion.update'), ['speed' => 'normal', 'festive_density' => 'normal'])->assertRedirect();
        $this->get('/')->assertDontSee('data-event-ambient', false);
        $this->admin()->get(route('event-themes.motion'))->assertOk()->assertSee('Show festive effects')->assertSee('Gold sparkles');
    }

    public function test_a_new_festive_effect_is_a_config_entry_and_the_admin_can_switch_one_effect_off(): void
    {
        config(['event-themes.festive.effects.bubbles' => ['label' => 'Rising bubbles', 'help' => 'Bubbles rise.', 'shape' => 'dot', 'count' => 10, 'colors' => ['#9fdcff'], 'size' => [2, 4], 'speed' => [0.2, 0.5]]]);

        $this->admin()->get(route('event-themes.motion'))->assertOk()->assertSee('Rising bubbles');

        $this->admin()->put(route('event-themes.motion.update'), ['speed' => 'normal', 'festive_on' => '1', 'festive_density' => 'normal', 'festive_kinds' => ['snow', 'stars', 'petals', 'bubbles']])->assertRedirect();

        $motion = app(Motion::class);
        $this->assertArrayNotHasKey('sparkles', $motion->festiveOptions());
        $this->assertArrayHasKey('bubbles', $motion->festiveOptions());
        $this->assertFalse($motion->festiveKindOn('sparkles'));
        $this->assertTrue($motion->festiveKindOn('bubbles'));
    }

    public function test_a_preset_used_by_an_event_cannot_be_deleted_but_an_unused_one_can(): void
    {
        app(PresetLoader::class)->load();
        $used = ThemePreset::query()->where('key', 'christmas')->firstOrFail();
        $unused = ThemePreset::query()->where('key', 'eid-ul-fitr')->firstOrFail();
        $this->event('2027-12-20 18:00', '2027-12-31 06:00', ['preset_id' => $used->id]);

        // The delete button is only offered for a preset no event uses.
        $this->admin()->get(route('event-themes.presets.edit', $used))->assertOk()->assertDontSee('Delete preset');
        $this->admin()->get(route('event-themes.presets.edit', $unused))->assertOk()->assertSee('Delete preset');

        $this->admin()->delete(route('event-themes.presets.destroy', $used))->assertSessionHas('event_error');
        $this->assertTrue(ThemePreset::query()->whereKey($used->id)->exists());

        $this->admin()->delete(route('event-themes.presets.destroy', $unused))->assertRedirect();
        $this->assertFalse(ThemePreset::query()->whereKey($unused->id)->exists());
    }

    public function test_the_module_works_with_another_websites_areas(): void
    {
        // A different project: its own area names and selectors, nothing from this website.
        config(['event-themes.areas' => [
            'masthead' => ['label' => 'Masthead', 'colors' => ['paint' => ['label' => 'Paint', 'rules' => ['.top, .top a:hover' => 'background-color'], 'var' => '--brand']]],
            'promo' => ['label' => 'Promo', 'art' => ['target' => '.promo', 'mode' => 'pattern']],
        ], 'event-themes.variable_prefix' => 'season']);
        app()->forgetInstance(Areas::class);

        $event = $this->event('2027-02-08 18:00', '2027-03-10 06:00', ['values' => ['colors' => ['masthead' => ['paint' => '#123456']]]]);
        $css = app(CssGenerator::class)->generate($event);

        $this->assertStringContainsString('--season-masthead-paint: #123456;', $css);
        $this->assertStringContainsString('--brand: #123456;', $css);
        $this->assertStringContainsString(':where(html[data-event-theme]) .top, :where(html[data-event-theme]) .top a:hover { background-color: #123456; }', $css);
        $this->assertStringNotContainsString('.header', $css);
        $this->assertSame(['bar', 'banner', 'masthead', 'promo'], array_keys(app(Areas::class)->all()));
    }
}
