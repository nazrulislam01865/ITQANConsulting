<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\SocialLink;
use Illuminate\Database\Seeder;

/**
 * Brand details and social links for a fresh install, from config/itqan.php.
 * Menus and home page content are seeded by LandingPageSeeder. Existing rows
 * are never overwritten.
 */
class ItqanWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        $content = config('itqan');

        $this->seedSiteSettings($content);
        $this->seedSocialLinks($content);
    }

    /** @param array<string,mixed> $content */
    private function seedSiteSettings(array $content): void
    {
        SiteSetting::query()->firstOrCreate([], [
            'site_name' => $content['site']['name'],
            'mark_text' => $content['site']['mark'],
            'tagline' => $content['site']['tagline'],
            'email' => $content['site']['email'],
            'address' => $content['site']['address'],
            'description' => $content['site']['description'],
            'primary_cta_text' => $content['site']['primary_cta']['text'],
            'primary_cta_route' => $content['site']['primary_cta']['route'],
            'copyright' => $content['footer']['copyright'],
        ]);
    }

    /** @param array<string,mixed> $content */
    private function seedSocialLinks(array $content): void
    {
        foreach ($content['social_links'] as $index => $social) {
            SocialLink::query()->firstOrCreate(
                ['platform' => $social['platform']],
                [
                    'label' => $social['label'],
                    'url' => $social['url'] ?? '#',
                    'icon_svg' => null,
                    'sort_order' => ($index + 1) * 10,
                    'is_active' => true,
                ]
            );
        }
    }
}
