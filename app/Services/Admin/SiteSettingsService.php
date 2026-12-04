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
     * @param  array{logo?:bool,favicon?:bool,pronunciation_audio?:bool}  $remove  "Remove" tick boxes; a new upload wins.
     */
    public function update(
        array $data,
        ?UploadedFile $logo = null,
        ?UploadedFile $favicon = null,
        ?UploadedFile $pronunciationAudio = null,
        array $remove = [],
    ): SiteSetting
    {
        $settings = SiteSetting::query()->firstOrCreate([], [
            'site_name' => 'ITQAN Consulting',
            'mark_text' => 'IC',
        ]);

        $settings->fill($data);
        $settings->logo_path = $this->file($logo, $settings->logo_path, 'site', ! empty($remove['logo']));
        // Stored like the logo; the previous clip is deleted when a new one is uploaded.
        $settings->pronunciation_audio_path = $this->file(
            $pronunciationAudio,
            $settings->pronunciation_audio_path,
            'site/audio',
            ! empty($remove['pronunciation_audio'])
        );

        if ($favicon) {
            Favicon::store($favicon);
        } elseif (! empty($remove['favicon'])) {
            // Back to the shipped ITQAN icon in public/icons.
            Favicon::restoreDefault();
        }

        $settings->save();

        return $settings;
    }

    private function file(?UploadedFile $upload, ?string $current, string $directory, bool $remove): ?string
    {
        if (! $upload && $remove) {
            return $this->imageUploadService->remove($current);
        }

        return $this->imageUploadService->replace($upload, $current, $directory);
    }
}
