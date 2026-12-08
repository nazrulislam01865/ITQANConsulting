<?php

namespace App\Services\Frontend;

use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use App\Models\Insight;
use App\Services\Translation\TranslationResolver;
use App\Support\SiteLocale;
use Illuminate\Database\Eloquent\Collection;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Prepares the redesigned home page content for the Blade views.
 *
 * Content comes from home_sections / home_section_items rows whose
 * section_key starts with "landing_". Field types are read from
 * config/landing.php so "lines" and "pairs" fields arrive in the views
 * as ready-to-loop arrays and images arrive as full URLs.
 *
 * On /bn and /zh-cn the published translations are put on the records first
 * (TranslationResolver); fields without one stay in English.
 */
class LandingPageContentService
{
    /** @return array<string,array<string,mixed>> Active sections keyed by short name (hero, services, ...). */
    public function sections(): array
    {
        if (! Schema::hasTable('home_sections') || ! Schema::hasTable('home_section_items')) {
            return [];
        }

        $prefix = (string) config('landing.prefix', 'landing_');

        return HomeSection::query()
            ->where('section_key', 'like', $prefix . '%')
            ->where('is_active', true)
            ->with('activeItems')
            ->ordered()
            ->get()
            ->mapWithKeys(fn (HomeSection $section): array => [
                substr($section->section_key, strlen($prefix)) => $this->section($section),
            ])
            ->all();
    }

    /** @return array<string,mixed> */
    private function section(HomeSection $section): array
    {
        $translations = app(TranslationResolver::class);
        $translations->apply($section);

        $definition = config('landing.sections.' . $section->section_key, []);
        $fields = $definition['fields'] ?? [];
        $settings = $this->settings($section->settings ?: [], $fields);

        $items = [];
        foreach ($section->activeItems as $item) {
            $translations->apply($item);
            $itemFields = $definition['items'][$item->item_type]['fields'] ?? [];
            $items[$item->item_type][] = $this->item($item, $itemFields);
        }

        $data = [
            'key' => $section->section_key,
            'anchor' => $definition['anchor'] ?? null,
            'label' => $section->label,
            'title' => $section->title,
            'lead' => $section->lead,
            'description' => $section->description,
            'paragraphs' => $this->lines((string) $section->description),
            'button' => $this->button($section->button_text, $section->button_route, $section->button_url),
            'settings' => $settings,
            'items' => $items,
            'filters' => $this->filters($items),
        ];

        // "Latest insights" lists stories from the Insights admin, not section items.
        if ($section->section_key === config('landing.prefix', 'landing_') . 'insights') {
            $data['stories'] = $this->latestInsights((int) ($settings['count'] ?? 3));
        }

        return $data;
    }

    /** Newest published stories, newest first. */
    private function latestInsights(int $count): Collection
    {
        if (! Schema::hasTable('insights')) {
            return new Collection();
        }

        return Insight::query()
            ->where('is_active', true)
            ->orderByDesc('published_on')
            ->orderByDesc('id')
            ->limit(in_array($count, [3, 6], true) ? $count : 3)
            ->get()
            ->each(fn (Insight $insight) => app(TranslationResolver::class)->apply($insight));
    }

    /** @param array<string,mixed> $fields */
    private function item(HomeSectionItem $item, array $fields): array
    {
        $rawSettings = is_array($item->settings) ? $item->settings : [];
        $settings = $this->settings($rawSettings, $fields);

        return [
            'id' => $item->id,
            'badge' => $item->badge,
            'title' => $item->title,
            'text' => $item->text,
            'subtitle' => $item->subtitle,
            // From the English words, so filters and links are the same in every language.
            'slug' => Str::slug((string) ($item->getOriginal('badge') ?: $item->getOriginal('title'))),
            'button' => $this->button($item->button_text, $item->button_route, $item->button_url, $item->button_class),
            'settings' => $settings,
            // Admin upload, else the picture shipped with the site, else the placeholder
            // (item types whose picture is optional show nothing instead).
            'image_url' => $this->storageUrl($rawSettings['image_path'] ?? null)
                ?? $this->storageUrl($rawSettings['default_image_path'] ?? null)
                ?? (isset($fields['image']) && ($fields['image']['placeholder'] ?? true) ? MediaUrl::placeholder() : null),
        ];
    }

    /**
     * Turns stored settings into view-ready values using the field types.
     *
     * @param array<string,mixed> $settings
     * @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    private function settings(array $settings, array $fields): array
    {
        foreach ($fields as $key => $field) {
            if (! str_starts_with($key, 'settings.')) {
                continue;
            }

            $name = substr($key, strlen('settings.'));
            $value = $settings[$name] ?? null;

            $settings[$name] = match ($field['type'] ?? 'text') {
                'lines' => $this->lines((string) $value),
                'pairs' => $this->pairs((string) $value),
                // The image set in the admin. A field never saved shows its default from
                // config/landing.php; a removed image (saved as empty) shows the placeholder.
                'image' => $this->storageUrl(is_string($value) ? $value : null)
                    ?? (array_key_exists($name, $settings) ? MediaUrl::placeholder() : ($this->storageUrl($field['default'] ?? null) ?? MediaUrl::placeholder())),
                default => $value,
            };
        }

        return $settings;
    }

    /** @return array{text:string,url:string,class:string}|null */
    private function button(?string $text, ?string $route, ?string $url, ?string $class = null): ?array
    {
        $text = trim((string) $text);

        if ($text === '') {
            return null;
        }

        $href = trim((string) $url);
        if ($href === '' && $route && Route::has($route)) {
            $href = route($route);
        }

        return [
            'text' => $text,
            'url' => SiteLocale::url($href),
            'class' => $class ?: 'blue',
        ];
    }

    /**
     * Distinct item badges, used as filter buttons (featured capabilities).
     *
     * @param array<string,array<int,array<string,mixed>>> $items
     * @return array<int,array{slug:string,label:string}>
     */
    private function filters(array $items): array
    {
        return collect($items['capability'] ?? [])
            ->filter(fn (array $item): bool => filled($item['badge']))
            ->map(fn (array $item): array => ['slug' => $item['slug'], 'label' => $item['badge']])
            ->unique('slug')
            ->values()
            ->all();
    }

    /** @return array<int,string> */
    private function lines(string $value): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $value) ?: []),
            fn (string $line): bool => $line !== ''
        ));
    }

    /** @return array<int,array{heading:string,text:string}> */
    private function pairs(string $value): array
    {
        return array_map(function (string $line): array {
            [$heading, $text] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');

            return ['heading' => $heading, 'text' => $text];
        }, $this->lines($value));
    }

    private function storageUrl(?string $path): ?string
    {
        return MediaUrl::for($path);
    }
}
