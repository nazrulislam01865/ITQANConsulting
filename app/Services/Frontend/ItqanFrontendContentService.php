<?php

namespace App\Services\Frontend;

use App\Models\FooterMenuItem;
use App\Models\NavigationMenuItem;
use App\Models\SiteSetting;
use App\Models\SocialLink;
use App\Services\Translation\TranslationResolver;
use Illuminate\Support\Facades\Schema;

/**
 * Brand details, header and footer menus and social links, from the admin
 * (Site Settings, Header Menu, Footer Menu, Social Links), with the defaults in
 * config/itqan.php when the database is empty. The home page sections
 * themselves come from LandingPageContentService.
 *
 * On /bn and /zh-cn the published translations of the menu labels and site
 * words are used (TranslationResolver).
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

        $site = app(TranslationResolver::class)->apply(clone $site);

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
            ->each(fn (NavigationMenuItem $item) => app(TranslationResolver::class)->apply($item))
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
            ->each(fn (FooterMenuItem $item) => app(TranslationResolver::class)->apply($item))
            ->groupBy('group_key')
            // Fixed column order on the site: "Get in touch" goes after Services, as the last column.
            ->sortBy(fn ($items, $key) => match ($key) {
                'company' => 0, 'services' => 1, 'explore' => 2, 'contact' => 3, default => 4,
            }, SORT_REGULAR, false)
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
