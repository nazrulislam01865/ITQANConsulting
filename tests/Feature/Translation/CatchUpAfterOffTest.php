<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Models\TranslationRequest;
use Itqan\TranslationEngine\TranslationManager;

/** English edited while translation was off still gets translated (for review) once it is back on. */
class CatchUpAfterOffTest extends TranslationTestCase
{
    public function test_english_changed_while_off_is_picked_up_after_switching_on(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);

        config(['translation.enabled' => false]);
        $item->update(['title' => 'How quickly do you reply?']);
        $source = $source->fresh();
        $this->assertSame(0, TranslationRequest::query()->where('source_id', $source->id)->where('source_version', $source->source_version)->count(), 'nothing queued while off');

        config(['translation.enabled' => true]);
        $manager = app(TranslationManager::class);
        $created = $manager->queueOutdated();

        $this->assertNotEmpty($created);
        $this->assertGreaterThan(0, TranslationRequest::query()->where('source_id', $source->id)->where('source_version', $source->source_version)->count());
        $this->assertSame([], $manager->queueOutdated(), 'a second run queues nothing more');
    }
}
