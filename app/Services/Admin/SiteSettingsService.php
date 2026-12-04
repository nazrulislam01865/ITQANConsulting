<?php

namespace App\Services\Admin;

use App\Models\SiteSetting;
use App\Support\Favicon;
use Illuminate\Http\UploadedFile;

class SiteSettingsService
{
    public function __construct(private readonly ImageUploadService $imageUploadService)
    {
    }

    /**
     * @param  array<string,mixed>  $data
     */
    public function update(
        array $data,
        ?UploadedFile $logo = null,
        ?UploadedFile $favicon = null,
        ?UploadedFile $pronunciationAudio = null,
    ): SiteSetting
    {
        $settings = SiteSetting::query()->firstOrCreate([], [
            'site_name' => 'ITQAN Consulting',
            'mark_text' => 'IC',
        ]);

        $settings->fill($data);
        $settings->logo_path = $this->imageUploadService->replace($logo, $settings->logo_path, 'site');
        // Stored like the logo; the previous clip is deleted when a new one is uploaded.
        $settings->pronunciation_audio_path = $this->imageUploadService->replace(
            $pronunciationAudio,
            $settings->pronunciation_audio_path,
            'site/audio'
        );

        if ($favicon) {
            Favicon::store($favicon);
        }

        $settings->save();

        return $settings;
    }
}
