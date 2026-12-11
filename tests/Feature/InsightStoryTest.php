<?php

namespace Tests\Feature;

use App\Models\Insight;
use App\Models\User;
use App\Support\StoryText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Insights: the rich text editor's story text, and the card and banner images. */
class InsightStoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'is_active' => true]);
    }

    /** @param array<string,mixed> $data */
    private function save(array $data, ?Insight $insight = null)
    {
        $payload = array_merge(['title' => 'Story', 'category' => 'Articles', 'is_active' => '1'], $data);

        $request = $this->actingAs($this->admin())->withSession(['admin_last_activity_at' => now()->timestamp]);

        return $insight
            ? $request->put(route('admin.insights.update', $insight), $payload)
            : $request->post(route('admin.insights.store'), $payload);
    }

    private function story(array $overrides = []): Insight
    {
        return Insight::query()->create(array_merge([
            'title' => 'A story',
            'slug' => 'a-story',
            'category' => 'Articles',
            'is_active' => true,
            'published_on' => '2026-12-11',
        ], $overrides));
    }

    // Story text ------------------------------------------------------------

    public function test_editor_html_is_kept_as_clean_story_lines(): void
    {
        $html = '<h2>Why it matters</h2><p>Plain <strong>bold</strong>, <em>italic</em> and <u>underlined</u> words.</p>'
            . '<h3>Steps</h3><ul><li>First</li><li>Second <a href="https://example.com/x?a=1&amp;b=2">link</a></li></ul>'
            . '<ol><li>One</li><li>Two</li></ol><blockquote>Quoted</blockquote><p><br></p>';

        $this->assertSame(implode("\n", [
            '## Why it matters',
            'Plain <strong>bold</strong>, <em>italic</em> and <u>underlined</u> words.',
            '### Steps',
            '- First',
            '- Second <a href="https://example.com/x?a=1&amp;b=2">link</a>',
            '1. One',
            '1. Two',
            '> Quoted',
        ]), StoryText::normalise($html));
    }

    public function test_unsafe_html_is_removed(): void
    {
        $html = '<p onclick="x()">Hi <script>alert(1)</script><a href="javascript:alert(1)">bad</a> '
            . '<a href=" JaVaScRiPt:alert(2)">worse</a> <a href="//evil.example">proto</a> <img src=x onerror=alert(3)> '
            . '<iframe src="https://evil.example"></iframe><span style="color:red">kept words</span></p>';

        $lines = StoryText::normalise($html);

        $this->assertSame('Hi bad worse proto kept words', $lines);

        $shown = StoryText::toHtml("A <script>alert(1)</script>line <a href=\"javascript:alert(1)\">x</a> <b onmouseover=\"y()\">b</b>");
        $this->assertSame('<p>A line x <strong>b</strong></p>', $shown);
    }

    public function test_old_plain_stories_still_show_and_open_in_the_editor(): void
    {
        $old = "Intro line.\n## Start small\nPick one team first.";

        $this->assertSame('<p>Intro line.</p><h2>Start small</h2><p>Pick one team first.</p>', StoryText::toHtml($old));
        $this->assertSame($old, StoryText::normalise($old), 'saving it again changes nothing');
        $this->assertSame($old, StoryText::normalise(StoryText::toHtml($old)), 'the editor round trip changes nothing');
    }

    public function test_lists_and_quotes_group_and_a_paragraph_that_looks_like_a_mark_stays_a_paragraph(): void
    {
        $lines = "- a\n- b\n1. x\n1. y\n> q1\n> q2\nplain";

        $this->assertSame(
            '<ul><li>a</li><li>b</li></ul><ol><li>x</li><li>y</li></ol><blockquote><p>q1</p><p>q2</p></blockquote><p>plain</p>',
            StoryText::toHtml($lines)
        );

        $saved = StoryText::normalise('<p>1. Not a list</p>');
        $this->assertSame('<p>1. Not a list</p>', StoryText::toHtml($saved));
    }

    public function test_local_digits_change_the_words_only_and_outside_links_open_in_a_new_tab(): void
    {
        $html = StoryText::toHtml('Call <a href="https://example.com/7">now 7</a>', fn (string $t) => str_replace('7', '৭', $t), true);

        $this->assertSame('<p>Call <a href="https://example.com/7" target="_blank" rel="noopener noreferrer">now ৭</a></p>', $html);
    }

    public function test_saving_a_story_from_the_editor_stores_story_lines_and_the_page_shows_them(): void
    {
        $this->save(['title' => 'Rich story', 'body' => '<h2>Heading</h2><p>Some <strong>bold</strong> text.</p><ul><li>Point</li></ul>'])
            ->assertSessionHasNoErrors();

        $insight = Insight::query()->where('title', 'Rich story')->firstOrFail();
        $this->assertSame("## Heading\nSome <strong>bold</strong> text.\n- Point", $insight->body);

        $this->get(route('insights.show', $insight))->assertOk()
            ->assertSee('<h2>Heading</h2><p>Some <strong>bold</strong> text.</p><ul><li>Point</li></ul>', false);
    }

    public function test_the_editor_opens_with_the_saved_story(): void
    {
        $insight = $this->story(['body' => "## Heading\nSome <strong>bold</strong> text."]);

        $this->actingAs($this->admin())->withSession(['admin_last_activity_at' => now()->timestamp])
            ->get(route('admin.insights.edit', $insight))->assertOk()
            ->assertSee('data-story-editor', false)
            ->assertSee('&lt;h2&gt;Heading&lt;/h2&gt;&lt;p&gt;Some &lt;strong&gt;bold&lt;/strong&gt; text.&lt;/p&gt;', false)
            ->assertSee('assets/vendor/quill/quill.js', false);
    }

    // Images ----------------------------------------------------------------

    public function test_card_and_banner_images_must_have_their_own_shape(): void
    {
        Storage::fake('public');

        $this->save(['image' => UploadedFile::fake()->image('card.jpg', 1200, 900)])
            ->assertSessionHasErrors(['image' => 'The card image is 1200 × 900 px. Please upload one that is 1600 × 1000 px (ratio 8:5) so it is not cropped or stretched.']);

        $this->save(['banner_image' => UploadedFile::fake()->image('banner.jpg', 1600, 1000)])
            ->assertSessionHasErrors('banner_image');

        $this->assertSame(0, Insight::query()->count());

        $this->save([
            'title' => 'With pictures',
            'image' => UploadedFile::fake()->image('card.jpg', 1600, 1000),
            'banner_image' => UploadedFile::fake()->image('banner.jpg', 1600, 800),
        ])->assertSessionHasNoErrors();

        $insight = Insight::query()->where('title', 'With pictures')->firstOrFail();
        $this->assertNotNull($insight->image_path);
        $this->assertNotNull($insight->banner_image_path);
        Storage::disk('public')->assertExists([$insight->image_path, $insight->banner_image_path]);
    }

    public function test_the_story_page_uses_the_banner_and_falls_back_to_the_card_image(): void
    {
        $withBanner = $this->story(['slug' => 'with-banner', 'image_path' => 'insights/card.jpg', 'banner_image_path' => 'insights/banner.jpg']);
        $this->get(route('insights.show', $withBanner))->assertOk()
            ->assertSee('class="article-banner" src="' . asset('storage/insights/banner.jpg') . '"', false)
            ->assertDontSee('article-image', false);

        $withoutBanner = $this->story(['slug' => 'no-banner', 'image_path' => 'insights/card.jpg']);
        $this->get(route('insights.show', $withoutBanner))->assertOk()
            ->assertSee('class="article-image" src="' . asset('storage/insights/card.jpg') . '"', false)
            ->assertDontSee('article-banner', false);

        // The list cards always use the card image.
        $this->get(route('insights.index'))->assertOk()
            ->assertSee(asset('storage/insights/card.jpg'), false)
            ->assertDontSee(asset('storage/insights/banner.jpg'), false);
    }

    public function test_the_banner_can_be_replaced_and_removed_without_touching_the_card_image(): void
    {
        Storage::fake('public');

        $this->save([
            'title' => 'Pictures',
            'image' => UploadedFile::fake()->image('card.jpg', 1600, 1000),
            'banner_image' => UploadedFile::fake()->image('banner.jpg', 1600, 800),
        ]);
        $insight = Insight::query()->where('title', 'Pictures')->firstOrFail();
        [$card, $banner] = [$insight->image_path, $insight->banner_image_path];

        $this->save(['title' => 'Pictures', 'remove_banner_image' => '1'], $insight)->assertSessionHasNoErrors();

        $insight->refresh();
        $this->assertNull($insight->banner_image_path);
        $this->assertSame($card, $insight->image_path);
        Storage::disk('public')->assertMissing($banner);
        Storage::disk('public')->assertExists($card);
    }
}
