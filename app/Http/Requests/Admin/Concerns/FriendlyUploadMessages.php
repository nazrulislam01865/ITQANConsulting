<?php

namespace App\Http\Requests\Admin\Concerns;

/**
 * Plain-language errors for admin file uploads, so a failed upload reads
 * "The hero background photo could not be uploaded..." instead of
 * "The images.image failed to upload."
 */
trait FriendlyUploadMessages
{
    /** Largest image or audio file the admin accepts, in KB (5 MB). */
    protected int $maxUploadKb = 5120;

    /**
     * @param array<string,string> $fields  input key => plain name, e.g. ['image' => 'story image']
     * @return array<string,string>
     */
    protected function uploadMessages(array $fields, string $kind = 'image'): array
    {
        $types = $kind === 'audio' ? 'an MP3, WAV, OGG or M4A file' : 'a JPG, PNG or WEBP image';
        $limit = $this->serverUploadLimit();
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

    /** The smaller of PHP's upload_max_filesize and post_max_size, e.g. "2 MB". */
    protected function serverUploadLimit(): string
    {
        $bytes = array_filter([
            $this->iniBytes((string) ini_get('upload_max_filesize')),
            $this->iniBytes((string) ini_get('post_max_size')),
        ]);

        if (! $bytes) {
            return 'unknown';
        }

        $mb = min($bytes) / 1048576;

        return ($mb >= 1 ? rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.') . ' MB' : round($mb * 1024) . ' KB');
    }

    private function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    /** "Background photo (also shown while the video loads)" -> "background photo". */
    protected function plainFieldName(string $label): string
    {
        $label = trim((string) preg_replace('/\s*\(.*?\)\s*/', ' ', $label));

        return $label === '' ? 'file' : lcfirst($label);
    }
}
