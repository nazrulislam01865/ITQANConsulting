<?php

namespace Tests\Feature\Translation;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Itqan\TranslationEngine\Console\ScanCommand;
use Itqan\TranslationEngine\Http\Middleware\TranslatePage;
use Itqan\TranslationEngine\Languages;
use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\ScreenText\Dictionary;
use Itqan\TranslationEngine\ScreenText\HtmlTranslator;
use Itqan\TranslationEngine\ScreenText\Segment;
use Itqan\TranslationEngine\Sources\ScreenTextProvider;
use Tests\TestCase;

/** Whole-page translation: nothing wrapped by hand. */
class ScreenTextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['translation.auto.enabled' => true, 'translation.enabled' => false, 'translation.auto.script' => false]);
        Language::query()->create(['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'is_active' => true, 'is_public' => true, 'sort_order' => 20]);
        app(Languages::class)->flush();
    }

    public function test_numbers_become_placeholders_and_come_back(): void
    {
        $segment = Segment::from("  Showing 1 to 25\n of 1,340 &amp; more ");

        $this->assertSame('Showing {n_a} to {n_b} of {n_c} & more', $segment->template);
        $this->assertSame('De 1 à 25 sur 1,340', $segment->restore('De {n_a} à {n_b} sur {n_c}'));
        $this->assertNull(Segment::from('12 / 300'));
        $this->assertNull(Segment::from('someone@example.com'));
    }

    public function test_html_is_translated_without_touching_markup_scripts_or_marked_parts(): void
    {
        $html = '<div x-on:click="open = a > b" @click.away="x" wire:model.live="q"><h1 class="t">Leave requests</h1>'
            . '<input type="text" placeholder="Search staff"><input type="submit" value="Save">'
            . '<script>var s = "Leave requests";</script>'
            . '<span translate="no">Leave requests</span><p class="x notranslate">Leave <b>requests</b></p><p>After</p></div>';

        $out = HtmlTranslator::translate($html, fn (string $t) => '[' . trim($t) . ']');

        $this->assertStringContainsString('<div x-on:click="open = a > b" @click.away="x" wire:model.live="q">', $out);
        $this->assertStringContainsString('<h1 class="t">[Leave requests]</h1>', $out);
        $this->assertStringContainsString('placeholder="[Search staff]"', $out);
        $this->assertStringContainsString('value="[Save]"', $out);
        $this->assertStringContainsString('var s = "Leave requests";', $out);
        $this->assertStringContainsString('<span translate="no">Leave requests</span>', $out);
        $this->assertStringContainsString('<p class="x notranslate">Leave <b>requests</b></p>', $out);
        $this->assertStringContainsString('<p>[After]</p>', $out);
    }

    public function test_scan_finds_blade_text_and_php_strings_but_not_values(): void
    {
        $blade = <<<'BLADE'
{{-- Not this --}}
<h1>Audit log</h1>
@if($x) <button title="Export all">Export</button> @else Nothing yet @endif
<p>Hello {{ $user->name }}</p>
<input placeholder="{{ $p }}"> <label>{{ __('Employee name') }}</label>
BLADE;

        $texts = array_merge(ScanCommand::fromBlade($blade), ScanCommand::fromPhp($blade . "return back()->with('status', 'Leave approved.'); __('auth.failed');"));
        $texts = array_map(fn ($t) => Segment::normalize($t), $texts);

        foreach (['Audit log', 'Export all', 'Export', 'Nothing yet', 'Employee name', 'Leave approved.'] as $expected) {
            $this->assertContains($expected, $texts);
        }

        $this->assertNotContains('Not this', $texts);
        $this->assertNotContains('Hello', $texts);
        $this->assertNotContains('auth.failed', $texts);
    }

    public function test_the_page_is_translated_on_the_server_and_livewire_updates_too(): void
    {
        $dictionary = app(Dictionary::class);
        $this->assertSame(2, $dictionary->register(['Leave requests', 'Showing 1 to 5 of 9']));
        $this->assertSame(0, $dictionary->register(['Leave   requests']));

        $this->publish('Leave requests', 'Demandes de congé');
        $this->publish('Showing {n_a} to {n_b} of {n_c}', 'Affichage de {n_a} à {n_b} sur {n_c}');

        app()->setLocale('fr');
        $middleware = app(TranslatePage::class);

        $page = $middleware->handle(Request::create('/hr/leave'), fn () => new Response('<html><body><h1>Leave requests</h1><p>Showing 6 to 10 of 42</p><p>Bob & Co</p></body></html>'));
        $this->assertStringContainsString('<h1>Demandes de congé</h1>', $page->getContent());
        $this->assertStringContainsString('Affichage de 6 à 10 sur 42', $page->getContent());
        $this->assertStringContainsString('<p>Bob & Co</p>', $page->getContent());

        $request = Request::create('/livewire/update', 'POST');
        $request->headers->set('X-Livewire', '1');
        $json = $middleware->handle($request, fn () => new JsonResponse(['components' => [['effects' => ['html' => '<div><h1>Leave requests</h1></div>']]]]));
        $this->assertSame('<div><h1>Demandes de congé</h1></div>', $json->getData(true)['components'][0]['effects']['html']);

        // The engine's own admin screens are never rewritten.
        $admin = $middleware->handle(Request::create('/admin/translations/all'), fn () => new Response('<h1>Leave requests</h1>'));
        $this->assertSame('<h1>Leave requests</h1>', $admin->getContent());
    }

    public function test_source_pages_are_left_alone_and_discovery_is_off_by_default(): void
    {
        app()->setLocale('en');
        $out = app(TranslatePage::class)->handle(Request::create('/'), fn () => new Response('<p>Brand new words</p>'));

        $this->assertSame('<p>Brand new words</p>', $out->getContent());
        app()->terminate();
        $this->assertSame(0, TranslationSource::query()->where('source_type', ScreenTextProvider::TYPE)->count());
    }

    public function test_discovery_on_source_pages_when_allowed(): void
    {
        config(['translation.auto.discover' => 'always']);
        app()->setLocale('en');

        app(TranslatePage::class)->handle(Request::create('/'), fn () => new Response('<p>Brand new words</p>'));
        app(Dictionary::class)->flushFound();

        $this->assertTrue(TranslationSource::query()->where('source_type', ScreenTextProvider::TYPE)->where('source_text', 'Brand new words')->exists());
    }

    public function test_the_dictionary_address_serves_published_text(): void
    {
        app(Dictionary::class)->register(['Leave requests']);
        $this->publish('Leave requests', 'Demandes de congé');

        $this->getJson('/translation/dictionary/fr')->assertOk()->assertJsonPath('entries.Leave requests', 'Demandes de congé');
        $this->getJson('/translation/dictionary/en')->assertNotFound();
    }

    private function publish(string $template, string $value): void
    {
        $source = TranslationSource::query()->where('source_type', ScreenTextProvider::TYPE)->where('source_text', $template)->firstOrFail();
        Translation::query()->create(['source_id' => $source->id, 'locale' => 'fr', 'value' => $value, 'source_version' => $source->source_version, 'source_hash' => $source->source_hash, 'source_text' => $source->source_text, 'origin' => 'manual', 'published_at' => now()]);
    }
}
