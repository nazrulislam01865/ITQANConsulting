<?php

namespace App\Services\Frontend;

use Illuminate\Support\Facades\Route;

/**
 * Shared data for the redesigned layout (header, footer, brand).
 * Menu links are resolved to plain hrefs here so the Blade views stay simple.
 */
class SiteLayoutService
{
    public function __construct(private readonly ItqanFrontendContentService $contentService)
    {
    }

    /** @return array{site:array<string,mixed>,navigation:array<int,array<string,string>>,footer:array<string,mixed>,socialLinks:array<int,array<string,mixed>>} */
    public function data(): array
    {
        $content = $this->contentService->content();

        $site = $content['site'];

        // Use the logo shipped with the redesign until one is uploaded in Site Settings.
        if (empty($site['logo_url']) && is_file(public_path('images/landing/logo.webp'))) {
            $site['logo_url'] = asset('images/landing/logo.webp');
        }

        // Same for the "how to say ITQAN" clip next to the logo. No file means no button.
        if (empty($site['pronunciation_audio_url']) && is_file(public_path('audio/itqan-consulting-english.mp3'))) {
            $site['pronunciation_audio_url'] = asset('audio/itqan-consulting-english.mp3');
        }

        $site['primary_cta']['href'] = $this->href(
            $site['primary_cta']['route'] ?? null,
            $site['primary_cta']['url'] ?? null,
            '/#contact'
        );

        $footer = $content['footer'];
        $footer['menus'] = array_map(fn (array $menu): array => [
            'title' => $menu['title'],
            'items' => $this->links($menu['items'] ?? []),
        ], array_values($footer['menus'] ?? []));

        return [
            'site' => $site,
            'navigation' => $this->links($content['navigation'] ?? []),
            'footer' => $footer,
            'socialLinks' => $content['social_links'] ?? [],
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $links
     * @return array<int,array{label:string,href:string}>
     */
    private function links(array $links): array
    {
        return array_map(fn (array $link): array => [
            'label' => (string) ($link['label'] ?? ''),
            'href' => $this->href($link['route'] ?? null, $link['url'] ?? null),
        ], $links);
    }

    private function href(?string $route, ?string $url, string $fallback = '#'): string
    {
        if (filled($url)) {
            return (string) $url;
        }

        if ($route && Route::has($route)) {
            // The old "contact" page is replaced by the contact section on the home page.
            return $route === 'contact' ? route('home') . '#contact' : route($route);
        }

        return $fallback;
    }
}
