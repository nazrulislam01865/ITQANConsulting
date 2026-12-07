<?php

namespace Tests\Feature;

use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\User;
use Database\Seeders\LandingPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Removing an image in the admin shows the mountain placeholder on the website. */
class LandingImagePlaceholderTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        $admin = User::factory()->create(['is_admin' => true, 'is_active' => true]);

        return $this->actingAs($admin)->withSession(['admin_last_activity_at' => now()->timestamp]);
    }

    public function test_removing_a_section_image_shows_the_placeholder(): void
    {
        $this->seed(LandingPageSeeder::class);
        $founder = HomeSection::query()->where('section_key', 'landing_founder')->firstOrFail();
        $founder->update(['settings' => array_merge($founder->settings ?? [], ['image' => 'home/landing/founder-upload.jpg'])]);

        $this->get(route('home'))->assertOk()->assertSee('home/landing/founder-upload.jpg', false);

        $this->admin()->put(route('admin.home.sections.update', $founder), [
            'label' => $founder->label,
            'title' => $founder->title,
            'is_active' => 1,
            'remove_images' => ['image' => 1],
        ])->assertRedirect();

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="founder-photo">\s*<img src="[^"]*images\/placeholder\.webp/', $html);

        $this->admin()->get(route('admin.home.sections.edit', $founder))
            ->assertOk()
            ->assertSee('images/placeholder.webp', false)
            ->assertDontSee('>Replace<', false);
    }

    public function test_removing_an_uploaded_process_photo_shows_the_placeholder(): void
    {
        $this->seed(LandingPageSeeder::class);
        $process = HomeSection::query()->where('section_key', 'landing_process')->firstOrFail();
        $process->update(['settings' => array_merge($process->settings ?? [], ['image' => 'home/landing/uploaded-office.png'])]);

        $this->get(route('home'))->assertOk()->assertSee('home/landing/uploaded-office.png', false);

        $this->admin()->put(route('admin.home.sections.update', $process), [
            'label' => $process->label,
            'title' => $process->title,
            'is_active' => 1,
            'remove_images' => ['image' => 1],
        ])->assertRedirect();

        $this->get(route('home'))->assertOk()->assertDontSee('uploaded-office.png', false)->assertSee('images/placeholder.webp', false);
    }

    public function test_section_photo_with_no_upload_shows_the_placeholder(): void
    {
        $this->seed(LandingPageSeeder::class);
        $founder = HomeSection::query()->where('section_key', 'landing_founder')->firstOrFail();
        $founder->update(['settings' => array_diff_key($founder->settings ?? [], ['image' => true])]);

        $html = $this->get(route('home'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="founder-photo">\s*<img src="[^"]*images\/placeholder\.webp/', $html);

        $this->admin()->get(route('admin.home.sections.edit', $founder))
            ->assertOk()
            ->assertSee('Placeholder', false)
            ->assertDontSee('>In use<', false);
    }

    public function test_testimonials_with_no_upload_show_the_placeholder(): void
    {
        $this->seed(LandingPageSeeder::class);

        $html = $this->get(route('home'))->assertOk()->getContent();
        preg_match('/id="testimonials".*?<\/section>/s', $html, $section);

        $this->assertNotEmpty($section);
        $this->assertStringContainsString('images/placeholder.webp', $section[0]);
        $this->assertStringNotContainsString('images/landing/', $section[0]);
    }

    public function test_removing_an_item_image_shows_the_placeholder(): void
    {
        $this->seed(LandingPageSeeder::class);
        $item = HomeSectionItem::query()
            ->where('item_type', 'capability')
            ->get()
            ->first(fn ($item) => ! empty($item->settings['default_image_path']));
        $this->assertNotNull($item);
        $shipped = $item->settings['default_image_path'];

        $this->admin()->put(route('admin.home.items.update', $item), [
            'item_type' => $item->item_type,
            'title' => $item->title,
            'text' => $item->text,
            'subtitle' => $item->subtitle,
            'is_active' => 1,
            'remove_image' => 1,
        ])->assertRedirect();

        $item->refresh();
        $this->assertNull($item->settings['image_path'] ?? null);
        $this->assertNull($item->settings['default_image_path'] ?? null);
        $this->assertFileExists(public_path($shipped));

        $this->get(route('home'))->assertOk()->assertSee('images/placeholder.webp', false);
    }
}
