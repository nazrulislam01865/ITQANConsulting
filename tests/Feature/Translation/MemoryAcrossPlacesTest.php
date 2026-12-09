<?php

namespace Tests\Feature\Translation;

use App\Models\TranslationMemory;
use App\Models\TranslationSource;
use App\Services\Translation\TranslationManager;
use App\Services\Translation\TranslationMemoryService;
use Illuminate\Support\Facades\DB;

/** The same English word in different places shares one saved translation. */
class MemoryAcrossPlacesTest extends TranslationTestCase
{
    public function test_the_same_text_in_another_place_reuses_the_saved_translation(): void
    {
        $section = $this->faqSection();
        $first = $this->faq($section, 'Testimonials', 'Yes.');
        $calls = $this->provider->calls;

        // The same word, but a different place on the page (e.g. the footer).
        config(['translation.enabled' => false]);
        $second = $this->faq($section, 'Testimonials', 'Yes.');
        $secondSource = $this->source($second);
        $secondSource->update(['context_key' => 'footer_label']);
        $this->assertNotSame($this->source($first)->context_key, $secondSource->fresh()->context_key);
        config(['translation.enabled' => true]);

        $manager = app(TranslationManager::class);
        $requests = $manager->queueMissing($secondSource->fresh(), ['bn', 'zh-CN']);
        $manager->dispatch($requests);

        $this->assertSame($calls, $this->provider->calls, 'no new translator call');
        $this->assertSame(1, TranslationMemory::query()->where('target_locale', 'bn')->where('source_text', 'Testimonials')->count(), 'one saved entry for both places');
        $this->assertSame(1, (int) TranslationMemory::query()->where('target_locale', 'bn')->where('source_text', 'Testimonials')->value('hit_count'));
    }

    public function test_the_key_ignores_the_place_but_not_the_text_type_or_the_language(): void
    {
        $memory = app(TranslationMemoryService::class);
        $item = $this->faq($this->faqSection(), 'Testimonials', 'Yes.');
        $source = $this->source($item);

        $moved = $source->replicate();
        $moved->context_key = 'navigation_label';

        $this->assertSame($memory->key($source, 'bn'), $memory->key($moved, 'bn'));

        $lines = $source->replicate();
        $lines->content_format = 'lines';
        $this->assertNotSame($memory->key($source, 'bn'), $memory->key($lines, 'bn'));
        $this->assertNotSame($memory->key($source, 'bn'), $memory->key($source, 'zh-CN'));
    }

    public function test_the_migration_merges_older_copies_made_one_per_place(): void
    {
        $hash = TranslationMemoryService::sourceHash('Testimonials');
        $row = fn (string $key, string $context, string $value, int $hits = 0, bool $reusable = true) => [
            'memory_key' => hash('sha256', $key), 'source_text' => 'Testimonials', 'source_hash' => $hash,
            'source_locale' => 'en', 'target_locale' => 'bn', 'context_key' => $context, 'format' => 'text',
            'value' => $value, 'provider' => 'openai', 'model' => 'gpt-6-luna', 'reusable' => $reusable,
            'origin' => 'ai', 'hit_count' => $hits, 'created_at' => now(), 'updated_at' => now(),
        ];

        DB::table('translation_memory')->insert([
            $row('a', 'nav_label', 'গ্রাহকদের মতামত', 2),
            $row('b', 'footer_label', 'গ্রাহকদের মতামত', 1),
            $row('c', 'sr_label', 'গ্রাহকদের মতামত'),
            $row('d', 'section_label', 'হাতে লেখা', 0),
        ]);

        (require base_path('database/migrations/2026_12_12_100001_merge_translation_memory_across_places.php'))->up();

        $kept = TranslationMemory::query()->where('reusable', true)->where('source_text', 'Testimonials')->get();
        $this->assertCount(1, $kept);
        $this->assertSame('গ্রাহকদের মতামত', $kept[0]->value);
        $this->assertSame(3, $kept[0]->hit_count, 'uses of the merged copies are added up');
        $this->assertSame(TranslationMemoryService::keyFor('en', 'bn', $hash, 'text'), $kept[0]->memory_key);

        // A different (hand-checked) translation is kept, but switched off.
        $off = TranslationMemory::query()->where('reusable', false)->get();
        $this->assertCount(1, $off);
        $this->assertSame('হাতে লেখা', $off[0]->value);
        $this->assertSame(2, TranslationMemory::query()->count());
    }
}
