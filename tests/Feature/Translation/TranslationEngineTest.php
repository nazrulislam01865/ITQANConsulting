<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Models\Language;
use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationRequest;
use Itqan\TranslationEngine\Models\TranslationSource;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use Itqan\TranslationEngine\TranslationValidator;
use Itqan\TranslationEngine\TranslationWorker;
use Illuminate\Support\Facades\Artisan;

class TranslationEngineTest extends TranslationTestCase
{
    public function test_languages_are_seeded_by_the_migration(): void
    {
        $this->assertSame(['en', 'bn', 'zh-CN'], Language::query()->ordered()->pluck('code')->all());
        $this->assertFalse(Language::query()->where('code', 'bn')->value('is_public'));
    }

    public function test_new_english_is_translated_once_per_language_and_published(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');

        $source = $this->source($item);
        $this->assertSame('How fast do you reply?', $source->source_text);

        $bn = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('[বাংলা ডেমো] How fast do you reply?', $bn->value);
        $this->assertSame(1, $bn->revision);
        $this->assertTrue(Translation::query()->where('source_id', $source->id)->where('locale', 'zh-CN')->exists());
        $this->assertSame(1, $bn->revisions()->count());
    }

    public function test_saving_the_same_english_or_changing_only_an_image_makes_no_new_work(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $calls = $this->provider->calls;
        $requests = TranslationRequest::query()->count();

        $item->update(['title' => 'How fast do you reply?']);
        $item->update(['sort_order' => 50, 'settings' => ['image_path' => 'uploads/x.webp']]);

        $this->assertSame($calls, $this->provider->calls);
        $this->assertSame($requests, TranslationRequest::query()->count());
    }

    public function test_changed_english_makes_a_suggestion_and_keeps_the_published_text_live(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);

        $source = $this->source($item);
        $this->assertSame(2, $source->source_version);

        $live = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('[বাংলা ডেমো] How fast do you reply?', $live->value);

        $suggestion = TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $this->assertSame('[বাংলা ডেমো] How quickly do you reply?', $suggestion->value);
        $this->assertSame(1, $suggestion->base_revision);
        $this->assertSame(2, TranslationSuggestion::query()->pending()->count(), 'one per language');
    }

    public function test_same_english_elsewhere_reuses_memory_without_calling_the_translator(): void
    {
        $section = $this->faqSection();
        $this->faq($section, 'Do you work with small teams?', 'Yes.');
        $calls = $this->provider->calls;

        $this->faq($section, 'Do you work with small teams?', 'Yes.');

        $this->assertSame($calls, $this->provider->calls);
        $this->assertSame(2, Translation::query()->where('locale', 'bn')->whereHas('source', fn ($q) => $q->where('source_type', 'home_section_item')->where('field', 'title'))->count());
        $this->assertTrue(TranslationRequest::query()->where('result_origin', 'memory')->exists());
    }

    public function test_changing_english_back_reuses_the_earlier_translation_for_free(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);
        $calls = $this->provider->calls;

        $item->update(['title' => 'How fast do you reply?']);

        $this->assertSame($calls, $this->provider->calls, 'no new translator call');
        $source = $this->source($item);
        $this->assertSame(3, $source->source_version);
        // The live text already fits the English again, so nothing waits for review.
        $this->assertSame(0, TranslationSuggestion::query()->pending()->where('source_id', $source->id)->count());
    }

    public function test_changing_english_back_treats_every_language_the_same_even_if_one_accepted_the_change(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $item->update(['title' => 'How quickly do you reply?']);
        $source = $this->source($item);

        // Chinese accepts the new wording; Bangla leaves it waiting.
        $zh = TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'zh-CN')->firstOrFail();
        app(\Itqan\TranslationEngine\TranslationApprovalService::class)->accept($zh, null);

        // The English is changed back.
        $item->update(['title' => 'How fast do you reply?']);

        // Nothing waits for review in either language, and both show the earlier text again.
        $this->assertSame(0, TranslationSuggestion::query()->pending()->where('source_id', $source->id)->count());
        foreach (['bn' => '[বাংলা ডেমো] How fast do you reply?', 'zh-CN' => '[中文演示] How fast do you reply?'] as $locale => $text) {
            $live = Translation::query()->where('source_id', $source->id)->where('locale', $locale)->firstOrFail();
            $this->assertTrue($live->isCurrentFor($source->fresh()), $locale . ' is up to date');
            $this->assertStringStartsWith(mb_substr($text, 0, 3), $live->value);
            $this->assertStringEndsWith('How fast do you reply?', $live->value);
        }
    }

    public function test_switched_off_translation_tracks_english_but_queues_nothing(): void
    {
        config(['translation.enabled' => false]);

        $this->faq($this->faqSection(), 'How fast do you reply?');

        $this->assertTrue(TranslationSource::query()->where('source_text', 'How fast do you reply?')->exists());
        $this->assertSame(0, TranslationRequest::query()->count());
        $this->assertSame(0, $this->provider->calls);
    }

    public function test_numbers_links_and_empty_fields_are_not_sent(): void
    {
        $section = $this->faqSection();
        $this->faq($section, '267+');

        $this->assertFalse(TranslationSource::query()->where('source_text', '267+')->value('active'));
        $this->assertNotContains('bn:267+', $this->provider->texts);
    }

    public function test_running_the_same_job_twice_publishes_once(): void
    {
        config(['translation.queue.connection' => 'null']); // jobs are not run on their own here
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');

        $request = TranslationRequest::query()->where('locale', 'bn')->whereHas('source', fn ($q) => $q->where('source_type', 'home_section_item')->where('field', 'title'))->firstOrFail();
        $worker = app(TranslationWorker::class);

        $this->assertSame('published', $worker->process($request->id));
        $this->assertSame('skipped', $worker->process($request->id));
        $this->assertSame(1, Translation::query()->where('source_id', $request->source_id)->where('locale', 'bn')->count());
    }

    public function test_work_for_old_english_is_dropped(): void
    {
        config(['translation.queue.connection' => 'null']);
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $old = TranslationRequest::query()->where('locale', 'bn')->whereHas('source', fn ($q) => $q->where('source_type', 'home_section_item')->where('field', 'title'))->firstOrFail();

        $item->update(['title' => 'How quickly do you reply?']);

        $this->assertSame(TranslationRequest::SUPERSEDED, $old->fresh()->status);
        $this->assertSame('skipped', app(TranslationWorker::class)->process($old->id));
        $this->assertSame(0, Translation::query()->where('source_id', $old->source_id)->count());
    }

    public function test_backfill_twice_creates_no_duplicates(): void
    {
        config(['translation.enabled' => false]);
        $this->faq($this->faqSection(), 'How fast do you reply?');
        config(['translation.enabled' => true]);

        Artisan::call('translation:backfill', ['--dry-run' => true]);
        $this->assertSame(0, TranslationRequest::query()->count(), 'dry run changes nothing');

        Artisan::call('translation:backfill');
        $after = TranslationRequest::query()->count();
        $this->assertGreaterThan(0, $after);

        Artisan::call('translation:backfill');
        $this->assertSame($after, TranslationRequest::query()->count());
    }

    public function test_audit_changes_nothing(): void
    {
        config(['translation.enabled' => false]);
        $this->faq($this->faqSection(), 'How fast do you reply?');
        $sources = TranslationSource::query()->count();

        $this->assertSame(0, Artisan::call('translation:audit'));
        $this->assertSame($sources, TranslationSource::query()->count());
        $this->assertSame(0, $this->provider->calls);
    }

    public function test_validator_rejects_broken_translations(): void
    {
        $validator = new TranslationValidator();

        $this->assertSame([], $validator->problems('One<br>Two', 'এক<br>দুই', 'html', 'bn'));
        $this->assertNotSame([], $validator->problems('One<br>Two', 'এক দুই', 'html', 'bn'), 'lost <br>');
        $this->assertNotSame([], $validator->problems("A\nB", 'এক', 'lines', 'bn'), 'lost a line');
        $this->assertNotSame([], $validator->problems('Hello there', 'Hello there', 'text', 'bn'), 'not Bangla');
        foreach (['pmwaypoint.com', 'Fleetman PLUS', 'Md. Rafiqul Islam', 'LinkedIn ↗', '© 2026 ITQAN Consulting.', 'HTML, CSS, JavaScript', 'Md Aminul Islam, PMP®'] as $name) {
            $this->assertSame([], $validator->problems($name, $name, 'text', 'bn'), 'names may stay as they are: ' . $name);
            $this->assertSame([], $validator->problems($name, $name, 'text', 'zh-CN'), 'names may stay as they are: ' . $name);
        }
        // Only the punctuation changed (Chinese list mark): still the same names.
        $this->assertSame([], $validator->problems('HTML, CSS, JavaScript', 'HTML、CSS、JavaScript', 'text', 'zh-CN'));
        $this->assertNotSame([], $validator->problems('Fleetman PLUS', 'Fleetman', 'text', 'bn'), 'changed but still not Bangla');
        $this->assertNotSame([], $validator->problems('Hi', '你好<script>x</script>', 'text', 'zh-CN'), 'unsafe html');
        $this->assertNotSame([], $validator->problems('See https://itqan.com now', '查看 现在', 'text', 'zh-CN'), 'lost link');
    }

    public function test_clear_fake_also_removes_demo_text_reused_from_memory_and_keeps_real_text(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);

        // Demo text that came back through memory or history no longer says "fake".
        $bn = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $bn->update(['origin' => 'memory']);

        // A real translation must be kept.
        $zh = Translation::query()->where('source_id', $source->id)->where('locale', 'zh-CN')->firstOrFail();
        $zh->update(['origin' => 'manual', 'value' => '你们多快回复？']);
        TranslationRequest::query()->where('source_id', $source->id)->where('locale', 'zh-CN')->update(['result_origin' => 'manual']);

        Artisan::call('translation:clear-fake', ['--force' => true]);

        $this->assertFalse(Translation::query()->whereKey($bn->id)->exists());
        $this->assertSame(0, TranslationRequest::query()->where('source_id', $source->id)->where('locale', 'bn')->count());
        $this->assertSame('你们多快回复？', $zh->fresh()->value);
        $this->assertSame(0, Translation::query()->where('value', 'like', '%[বাংলা ডেমো]%')->count());

        // Backfill now queues real work for Bangla only.
        Artisan::call('translation:backfill');
        $this->assertSame(1, TranslationRequest::query()->where('source_id', $source->id)->where('locale', 'bn')->count());
        $this->assertSame(1, TranslationRequest::query()->where('source_id', $source->id)->where('locale', 'zh-CN')->count());
    }
}
