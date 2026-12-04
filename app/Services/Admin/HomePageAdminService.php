<?php

namespace App\Services\Admin;

use App\Models\HomeSection;
use App\Models\HomeSectionItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class HomePageAdminService
{
    public function __construct(private readonly ImageUploadService $imageUploadService)
    {
    }

    /** @param array<string,mixed> $data */
    public function updateSection(
        HomeSection $section,
        array $data,
        ?UploadedFile $founderImage = null,
        ?UploadedFile $qrImage = null,
        array $images = []
    ): HomeSection
    {
        $settings = $section->settings ?: [];

        if (array_key_exists('settings', $data)) {
            foreach (($data['settings'] ?? []) as $key => $value) {
                $settings[$key] = is_string($value) ? trim($value) : ($value ?? '');
            }
        }

        if ($section->section_key === 'home_hero') {
            unset(
                $settings['image'],
                $settings['image_path'],
                $settings['background_image'],
                $settings['background_image_path'],
                $settings['hero_image'],
                $settings['hero_image_path'],
                $settings['banner_image'],
                $settings['banner_image_path']
            );
        }

        if ($section->section_key === 'home_founder') {
            $settings['image_path'] = $this->imageUploadService->replace(
                $founderImage,
                $settings['image_path'] ?? null,
                'home/founder'
            );
        }

        if ($section->section_key === 'home_cta') {
            $settings['qr_image_path'] = $this->imageUploadService->replace(
                $qrImage,
                $settings['qr_image_path'] ?? null,
                'home/digital-contact'
            );
        }

        $settings = $this->storeLandingSectionImages($section, $settings, $images, (array) ($data['remove_images'] ?? []));

        $section->fill([
            'label' => $data['label'] ?? null,
            'title' => $this->cleanLimitedHtml($data['title'] ?? null),
            'lead' => $data['lead'] ?? null,
            'description' => $data['description'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'button_route' => $data['button_route'] ?? null,
            'button_url' => $data['button_url'] ?? null,
            'settings' => $settings,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ])->save();

        return $section;
    }

    /** @param array<string,mixed> $data */
    public function createItem(HomeSection $section, array $data, ?UploadedFile $image = null): HomeSectionItem
    {
        $sortOrder = $this->requestedSortOrder($data)
            ?? $this->nextItemSortOrder($section, $data['item_type'] ?? 'card');

        return $section->items()->create($this->normalizeItem(
            $data,
            $sortOrder,
            $image
        ));
    }

    /** @param array<string,mixed> $data */
    public function updateItem(HomeSectionItem $item, array $data, ?UploadedFile $image = null): HomeSectionItem
    {
        $sortOrder = $this->requestedSortOrder($data) ?? $item->sort_order;
        $item->update($this->normalizeItem($data, $sortOrder, $image, $item));

        return $item;
    }

    public function deleteItem(HomeSectionItem $item): void
    {
        $item->delete();
    }

    /**
     * Saves a new order for one item list (one section, one item type) as
     * 10, 20, 30... The ids must be exactly the items of that list.
     *
     * @param array<int,int|string> $ids item ids, first to last
     * @return bool false when the ids do not match the list (nothing is saved)
     */
    public function reorderItems(HomeSection $section, string $itemType, array $ids): bool
    {
        $ids = array_map('intval', array_values($ids));
        $current = $section->items()->where('item_type', $itemType)->pluck('id')->all();

        $given = $ids;
        sort($given);
        sort($current);

        if ($given !== $current || count($ids) !== count(array_unique($ids))) {
            return false;
        }

        DB::transaction(function () use ($ids): void {
            foreach ($ids as $index => $id) {
                HomeSectionItem::query()->whereKey($id)->update(['sort_order' => ($index + 1) * 10]);
            }
        });

        return true;
    }

    /** @param array<string,mixed> $data */
    private function normalizeItem(array $data, int $sortOrder, ?UploadedFile $image = null, ?HomeSectionItem $existingItem = null): array
    {
        $settings = [];

        foreach (($data['settings'] ?? []) as $key => $value) {
            $settings[$key] = is_string($value) ? trim($value) : $value;
        }

        if ($existingItem && is_array($existingItem->settings)) {
            $settings = array_merge($existingItem->settings, $settings);
        }

        $itemType = $data['item_type'] ?? 'card';
        $badge = $data['badge'] ?? null;

        if ($itemType === 'social_link') {
            $badge = $settings['platform'] ?? $badge;
        }

        if ($itemType === 'problem') {
            $data['title'] = $settings['problem'] ?? ($data['title'] ?? null);
            $data['text'] = $settings['summary'] ?? $settings['response'] ?? ($data['text'] ?? null);
        }

        $removeImage = ! empty($data['remove_image']);

        if ($itemType !== 'work' && $this->isLandingItemType($itemType)) {
            $settings = $this->storeImage($settings, 'image_path', $image, $removeImage, 'home/landing-items');
        }

        if ($itemType === 'work') {
            $settings = $this->storeImage($settings, 'image_path', $image, $removeImage, 'home/work-cards');
        }

        return [
            'item_type' => $itemType,
            'badge' => $badge,
            'title' => $data['title'] ?? null,
            'text' => isset($data['text']) ? $this->cleanLimitedHtml($data['text']) : null,
            'subtitle' => $data['subtitle'] ?? null,
            'button_text' => $data['button_text'] ?? null,
            'button_route' => $data['button_route'] ?? null,
            'button_url' => $data['button_url'] ?? null,
            'button_class' => $data['button_class'] ?? null,
            'settings' => $settings,
            'sort_order' => $sortOrder,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }


    /**
     * Saves uploaded images for "landing_" sections. Each image field in
     * config/landing.php (type "image") keeps its file path in settings.
     *
     * @param array<string,mixed> $settings
     * @param array<string,UploadedFile|null> $images
     * @param array<string,mixed> $remove  "Remove image" tick boxes, keyed like $images
     * @return array<string,mixed>
     */
    private function storeLandingSectionImages(HomeSection $section, array $settings, array $images, array $remove = []): array
    {
        $fields = config('landing.sections.' . $section->section_key . '.fields', []);

        foreach ($fields as $key => $field) {
            if (($field['type'] ?? null) !== 'image' || ! str_starts_with($key, 'settings.')) {
                continue;
            }

            $name = substr($key, strlen('settings.'));
            $file = $images[$name] ?? null;
            $settings = $this->storeImage(
                $settings,
                $name,
                $file instanceof UploadedFile ? $file : null,
                ! empty($remove[$name]),
                'home/landing'
            );
        }

        return $settings;
    }

    /**
     * Upload, keep or clear one uploaded image kept in a settings array.
     *
     * The setting holds only an admin upload. Clearing it ("Restore default"
     * or "Remove") stores null, so the site shows the field's default again
     * (config/landing.php 'default', or the item's settings.default_image_path).
     * A new upload always wins over the remove request.
     *
     * @param array<string,mixed> $settings
     * @return array<string,mixed>
     */
    private function storeImage(array $settings, string $name, ?UploadedFile $file, bool $remove, string $directory): array
    {
        $current = is_string($settings[$name] ?? null) && $settings[$name] !== '' ? $settings[$name] : null;

        $settings[$name] = match (true) {
            $file !== null => $this->imageUploadService->replace($file, $current, $directory),
            $remove => $this->imageUploadService->remove($current),
            default => $current,
        };

        return $settings;
    }

    private function isLandingItemType(string $itemType): bool
    {
        foreach (config('landing.sections', []) as $section) {
            if (array_key_exists($itemType, $section['items'] ?? [])) {
                return true;
            }
        }

        return false;
    }

    /** @param array<string,mixed> $data */
    private function requestedSortOrder(array $data): ?int
    {
        if (! array_key_exists('sort_order', $data) || $data['sort_order'] === null || $data['sort_order'] === '') {
            return null;
        }

        return (int) $data['sort_order'];
    }

    private function nextItemSortOrder(HomeSection $section, string $itemType): int
    {
        $maxSort = $section->items()
            ->where('item_type', $itemType)
            ->max('sort_order');

        if ($maxSort === null) {
            $maxSort = $section->items()->max('sort_order') ?? 0;
        }

        return ((int) $maxSort) + 10;
    }

    private function cleanLimitedHtml(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim(strip_tags($value, '<br><span><strong><b><em><i>'));
    }
}
