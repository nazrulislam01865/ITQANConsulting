<?php

namespace Database\Seeders;

use Itqan\TranslationEngine\LanguageCatalogue;
use Itqan\TranslationEngine\Models\Language;
use Illuminate\Database\Seeder;

/**
 * English (the original), Bangla and Simplified Chinese, with their details
 * from the translation engine's language catalogue. Safe to run again: new
 * languages are added, but switches changed in the admin are kept. More
 * languages are added in Admin > Translations > Languages.
 */
class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = app(LanguageCatalogue::class);

        $languages = [
            ['code' => 'en', 'is_default' => true, 'auto_translate' => false, 'is_public' => true, 'sort_order' => 10],
            ['code' => 'bn', 'is_default' => false, 'auto_translate' => true, 'is_public' => false, 'sort_order' => 20],
            ['code' => 'zh-CN', 'is_default' => false, 'auto_translate' => true, 'is_public' => false, 'sort_order' => 30],
        ];

        foreach ($languages as $language) {
            $details = $catalogue->attributes($language['code']);
            $existing = Language::query()->where('code', $language['code'])->first();

            if ($existing) {
                // Missing details are filled in; anything set in the admin (and the on/off switches) is kept.
                $missing = array_filter($details, fn ($value, string $key) => blank($existing->getAttribute($key)), ARRAY_FILTER_USE_BOTH);
                $existing->fill($missing)->save();

                continue;
            }

            Language::query()->create($details + $language + ['is_active' => true]);
        }
    }
}
