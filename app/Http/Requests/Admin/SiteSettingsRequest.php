<?php

namespace App\Http\Requests\Admin;

use App\Support\Favicon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class SiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:120'],
            'mark_text' => ['nullable', 'string', 'max:10'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'favicon' => [
                'nullable',
                'file',
                'max:1024',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! $value instanceof UploadedFile) {
                        return;
                    }

                    $extension = strtolower($value->getClientOriginalExtension() ?: $value->extension() ?: '');

                    if (! in_array($extension, Favicon::ALLOWED_EXTENSIONS, true)) {
                        $fail('The favicon must be an ICO, PNG, WEBP, JPG, or JPEG file.');
                    }
                },
            ],
            'pronunciation_audio' => [
                'nullable',
                'file',
                'max:5120',
                'extensions:mp3,wav,ogg,m4a',
                'mimetypes:audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/wave,audio/vnd.wave,audio/ogg,application/ogg,audio/mp4,audio/x-m4a,audio/m4a,audio/aac,video/mp4',
            ],
            'tagline' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:500'],
            'primary_cta_text' => ['nullable', 'string', 'max:80'],
            'primary_cta_route' => ['nullable', 'string', 'max:80'],
            'footer_bottom_left' => ['nullable', 'string', 'max:255'],
            'copyright' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'pronunciation_audio.extensions' => 'The pronunciation audio must be an MP3, WAV, OGG, or M4A file.',
            'pronunciation_audio.mimetypes' => 'The pronunciation audio must be an MP3, WAV, OGG, or M4A file.',
            'pronunciation_audio.max' => 'The pronunciation audio may not be larger than 5 MB.',
        ];
    }
}
