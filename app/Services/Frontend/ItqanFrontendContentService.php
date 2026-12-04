<?php

namespace App\Services\Frontend;

use App\Models\FooterMenuItem;
use App\Models\NavigationMenuItem;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use Illuminate\Support\Facades\Schema;

/**
 * Brand details, header and footer menus and social links, from the admin
 * (Site Settings, Header Menu, Footer Menu, Social Links), with the defaults in
 * config/itqan.php when the database is empty. The home page sections
 * themselves come from LandingPageContentService.
 */
class ItqanFrontendContentService
{
    /** @return array<string,mixed> */
    public function content(): array
    {
        $content = config('itqan');

        if (! $this->databaseReady()) {
            return $content;
        }

        $content = $this->applySiteSettings($content);
        $content = $this->applyMenus($content);

        return $this->applySocialLinks($content);
    }

    private function databaseReady(): bool
    {
        return Schema::hasTable('site_settings')
            && Schema::hasTable('navigation_menu_items')
            && Schema::hasTable('footer_menu_items');
    }

    /** @param array<string,mixed> $content */
    private function applySiteSettings(array $content): array
    {
        $site = SiteSetting::current();

        if (! $site) {
            return $content;
        }

        $content['site'] = array_merge($content['site'], [
            'name' => $site->site_name,
            'mark' => $site->mark_text ?: 'IC',
            'logo_url' => $site->logoUrl(),
            'pronunciation_audio_url' => $site->pronunciationAudioUrl(),
            'tagline' => $site->tagline ?: '',
            'email' => $site->email ?: '',
            'address' => $site->address ?: '',
            'description' => $site->description ?: '',
            'primary_cta' => [
                'text' => $site->primary_cta_text ?: 'Book a Consultation',
                'route' => $site->primary_cta_route ?: 'contact',
            ],
        ]);

        $content['footer']['copyright'] = $site->copyright ?: $content['footer']['copyright'];

        return $content;
    }

    /** @param array<string,mixed> $content */
    private function applyMenus(array $content): array
    {
        $navigation = NavigationMenuItem::query()
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(fn (NavigationMenuItem $item): array => [
                'label' => $item->label,
                'route' => $item->route_name,
                'url' => $item->url,
            ])
            ->all();

        if ($navigation !== []) {
            $content['navigation'] = $navigation;
        }

        $footerGroups = FooterMenuItem::query()
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->groupBy('group_key')
            ->map(fn ($items) => [
                'title' => $items->first()->group_title,
                'items' => $items->map(fn (FooterMenuItem $item): array => [
                    'label' => $item->label,
                    'route' => $item->route_name,
                    'url' => $item->url,
                ])->values()->all(),
            ])
            ->all();

        if ($footerGroups !== []) {
            $content['footer']['menus'] = $footerGroups;
        }

        return $content;
    }


    /** @param array<string,mixed> $content */
    private function applySocialLinks(array $content): array
    {
        if (! Schema::hasTable('social_links')) {
            return $content;
        }

        $links = SocialLink::query()
            ->where('is_active', true)
            ->ordered()
            ->get()
            ->map(fn (SocialLink $link): array => [
                'platform' => $link->platform,
                'label' => $link->label,
                'url' => $link->url ?: '#',
                'icon_url' => $link->resolvedIconUrl(),
                'icon_source' => $link->iconSourceLabel(),
            ])
            ->values()
            ->all();

        if ($links !== []) {
            $content['social_links'] = $links;
        }

        return $content;
    }
}
