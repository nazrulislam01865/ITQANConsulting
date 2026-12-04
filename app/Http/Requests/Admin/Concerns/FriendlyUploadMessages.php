<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Support\AdminUpload;

/**
 * Plain-language errors for admin file uploads, so a failed upload reads
 * "The Hero background photo could not be uploaded..." instead of
 * "The images.image failed to upload." The admin media field
 * (admin/partials/media-field.blade.php) shows the same wording in the browser.
 */
trait FriendlyUploadMessages
{
    /** Largest image or audio file the admin accepts, in KB (5 MB). */
    protected int $maxUploadKb = AdminUpload::MAX_KB;

    /**
     * @param array<string,string> $fields  input key => plain name, e.g. ['image' => 'story image']
     * @return array<string,string>
     */
    protected function uploadMessages(array $fields, string $kind = 'image'): array
    {
        $types = $kind === 'audio' ? 'an MP3, WAV, OGG or M4A file' : 'a JPG, PNG or WEBP image';
        $limit = AdminUpload::serverLimitLabel();
        $messages = [];

        foreach ($fields as $key => $name) {
            $messages["{$key}.uploaded"] = "The {$name} could not be uploaded. It may be bigger than the server allows (currently {$limit}). Try a smaller file.";
            $messages["{$key}.max"] = "The {$name} is too big. Please use a file up to " . intdiv($this->maxUploadKb, 1024) . ' MB.';
            foreach (['file', 'image', 'mimes', 'mimetypes', 'extensions'] as $rule) {
                $messages["{$key}.{$rule}"] = "The {$name} must be {$types}.";
            }
        }

        return $messages;
    }

    protected function serverUploadLimit(): string
    {
        return AdminUpload::serverLimitLabel();
    }

    protected function plainFieldName(string $label): string
    {
        return AdminUpload::plainName($label);
    }
}
