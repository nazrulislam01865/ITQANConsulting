<?php

namespace Tests\Feature\Translation;

use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\Providers\FakeTranslationProvider;
use Itqan\TranslationEngine\TranslationManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Shared setup: demo translator that counts its calls, translation switched on, jobs run at once. */
abstract class TranslationTestCase extends TestCase
{
    use RefreshDatabase;

    protected CountingFakeProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        TranslationManager::forgetReady();
        config([
            'translation.enabled' => true,
            'translation.driver' => 'fake',
            'translation.queue.connection' => 'sync',
        ]);

        $this->provider = new CountingFakeProvider();
        $this->app->instance(FakeTranslationProvider::class, $this->provider);
    }

    protected function source(HomeSectionItem $item, string $field = 'title'): TranslationSource
    {
        return TranslationSource::query()
            ->where('source_type', 'home_section_item')
            ->where('source_key', (string) $item->id)
            ->where('field', $field)
            ->firstOrFail();
    }

    protected function faqSection(): HomeSection
    {
        return HomeSection::query()->create([
            'section_key' => 'landing_faq',
            'admin_title' => 'Questions (FAQ)',
            'title' => 'Common questions',
            'sort_order' => 10,
            'is_active' => true,
        ]);
    }

    protected function faq(HomeSection $section, string $question, string $answer = 'We reply within one working day.'): HomeSectionItem
    {
        return $section->items()->create([
            'item_type' => 'faq',
            'title' => $question,
            'text' => $answer,
            'sort_order' => 10,
            'is_active' => true,
        ]);
    }
}

class CountingFakeProvider extends FakeTranslationProvider
{
    public int $calls = 0;

    /** @var list<string> */
    public array $texts = [];

    public function translate(array $items, string $sourceLocale, string $targetLocale, array $context = []): array
    {
        $this->calls++;
        foreach ($items as $item) {
            $this->texts[] = $targetLocale . ':' . $item['text'];
        }

        $this->contexts[] = $context;
        $result = parent::translate($items, $sourceLocale, $targetLocale, $context);

        if ($this->rewrite) {
            $result['items'] = array_map($this->rewrite, $result['items']);
        }

        return $result;
    }

    /** @var list<array<string,mixed>> what was sent besides the text (glossary…) */
    public array $contexts = [];

    /** Changes every answer, to imitate a translator that breaks a rule. */
    public ?\Closure $rewrite = null;
}
