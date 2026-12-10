<?php

namespace Tests\Feature\Translation;

use Itqan\TranslationEngine\Models\TranslationRequest;
use App\Models\User;
use Illuminate\Support\Str;

/** Loading indicators: the live status endpoint and the page markers the spinner script uses. */
class TranslationLiveStatusTest extends TranslationTestCase
{
    private function admin(): static
    {
        return $this->actingAs(User::factory()->create(['is_admin' => true, 'is_active' => true]))
            ->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    public function test_the_status_reports_open_work_and_what_is_still_being_made(): void
    {
        $item = $this->faq($this->faqSection(), 'How fast do you reply?');
        $source = $this->source($item);

        // Everything finished (sync queue): nothing open, every language up to date.
        $done = $this->admin()->getJson(route('translation-engine.progress', ['ids' => (string) $source->id]))->assertOk();
        $done->assertJsonPath('open', 0)->assertJsonPath('summary.busy', false);

        // A language still being made.
        TranslationRequest::query()->create([
            'generation_key' => Str::uuid()->toString(), 'source_id' => $source->id, 'locale' => 'bn',
            'source_version' => $source->source_version, 'memory_key' => 'x', 'status' => TranslationRequest::PENDING,
        ]);

        $live = $this->admin()->getJson(route('translation-engine.progress', ['ids' => (string) $source->id]))->assertOk();
        $live->assertJsonPath('open', 1)->assertJsonPath('summary.busy', true);
        $this->assertContains('queued', array_column($live->json('summary.lines'), 'state'));
        $live->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_the_status_needs_an_admin_and_ignores_bad_ids(): void
    {
        $this->getJson(route('translation-engine.progress'))->assertRedirect();

        $this->admin()->getJson(route('translation-engine.progress', ['ids' => "1;drop,abc,-5"]))
            ->assertOk()->assertJsonPath('summary', null);
    }

    public function test_pages_that_list_work_carry_the_live_region(): void
    {
        $this->admin()->get(route('translation-engine.index'))->assertOk()->assertSee('data-tr-live-region', false);
        $this->admin()->get(route('translation-engine.list'))->assertOk()->assertSee('data-tr-live-region', false);
    }
}
