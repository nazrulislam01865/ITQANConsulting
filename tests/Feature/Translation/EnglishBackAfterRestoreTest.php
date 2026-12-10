<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Models\Translation;
use Itqan\TranslationEngine\Models\TranslationSuggestion;
use Itqan\TranslationEngine\ChangeReport;
use Itqan\TranslationEngine\TranslationApprovalService;

/** English changed, one language restored to its older text, English changed back: nothing is left to review. */
class EnglishBackAfterRestoreTest extends TranslationTestCase
{
    public function test_nothing_waits_in_review_and_the_message_has_no_review_link(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);
        $item->update(['title' => 'How quickly do you reply?']);

        $approvals = app(TranslationApprovalService::class);
        $approvals->accept(TranslationSuggestion::query()->pending()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail(), null);
        $bn = Translation::query()->where('source_id', $source->id)->where('locale', 'bn')->firstOrFail();
        $approvals->restore($bn->revisions()->where('revision', 1)->firstOrFail(), null);

        $item->update(['title' => 'How fast do you reply?']);

        $this->assertSame(0, TranslationSuggestion::query()->pending()->where('source_id', $source->id)->count());
        $summary = app(ChangeReport::class)->summary([$source->id]);
        $this->assertSame(['current', 'current'], array_column($summary['lines'], 'state'));
        $this->assertNull($summary['link']);
        $this->assertFalse($summary['busy']);
    }
}
