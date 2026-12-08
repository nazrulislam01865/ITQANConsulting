<?php

namespace Database\Seeders;

use App\Models\Language;
use Illuminate\Database\Seeder;

/**
 * English (the original), Bangla and Simplified Chinese. Safe to run again:
 * new languages are added, but switches changed in the admin are kept.
 */
class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_default' => true, 'auto_translate' => false, 'is_public' => true, 'sort_order' => 10],
            ['code' => 'bn', 'name' => 'Bangla', 'native_name' => 'বাংলা', 'is_default' => false, 'auto_translate' => true, 'is_public' => false, 'sort_order' => 20],
            ['code' => 'zh-CN', 'name' => 'Chinese (Simplified)', 'native_name' => '简体中文', 'is_default' => false, 'auto_translate' => true, 'is_public' => false, 'sort_order' => 30],
        ];

        foreach ($languages as $language) {
            $existing = Language::query()->where('code', $language['code'])->first();

            if ($existing) {
                // Names may be corrected; the on/off switches stay as the admin left them.
                $existing->fill([
                    'name' => $language['name'],
                    'native_name' => $language['native_name'],
                    'sort_order' => $language['sort_order'],
                ])->save();

                continue;
            }

            Language::query()->create($language + ['direction' => 'ltr', 'is_active' => true]);
        }
    }
}
