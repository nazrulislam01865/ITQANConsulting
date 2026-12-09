<?php

namespace Tests\Feature;

use App\Models\FooterMenuItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** "Get in touch" is the last footer column, after Services. */
class FooterOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_in_touch_is_the_last_footer_column(): void
    {
        foreach (['contact' => 'Get in touch', 'services' => 'Services', 'company' => 'Company', 'explore' => 'Explore'] as $key => $title) {
            FooterMenuItem::query()->create([
                'group_key' => $key, 'group_title' => $title, 'label' => $title.' link', 'route_name' => null,
                'url' => '/#x', 'sort_order' => 1, 'is_active' => true,
            ]);
        }

        $html = $this->get('/')->getContent();

        $positions = collect(['Company', 'Services', 'Explore', 'Get in touch'])
            ->map(fn (string $title) => strpos($html, '<h3>'.$title.'</h3>'));

        $this->assertNotContains(false, $positions->map(fn ($p) => $p !== false)->all());
        $this->assertSame($positions->sort()->values()->all(), $positions->values()->all());
    }
}
