<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\FriendlyUploadMessages;
use App\Support\Favicon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class SiteSettingsRequest extends FormRequest
{
    use FriendlyUploadMessages;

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
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb],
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
                'max:' . $this->maxUploadKb,
                'extensions:mp3,wav,ogg,m4a',
                'mimetypes:audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/wave,audio/vnd.wave,audio/ogg,application/ogg,audio/mp4,audio/x-m4a,audio/m4a,audio/aac,video/mp4',
            ],
            // "Remove" tick boxes. A new upload in the same save wins.
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'remove_pronunciation_audio' => ['nullable', 'boolean'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'description' => ['nullable', 'string', 'max:500'],
            'primary_cta_text' => ['nullable', 'string', 'max:80'],
            'primary_cta_route' => ['nullable', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Http\Controllers\Admin\SiteSettingController::CTA_TARGETS))],
            'copyright' => ['nullable', 'string', 'max:120'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return array_merge(
            $this->uploadMessages(['logo' => 'logo image']),
            $this->uploadMessages(['pronunciation_audio' => 'pronunciation audio'], 'audio'),
            [
                'favicon.uploaded' => 'The favicon could not be uploaded. It may be bigger than the server allows (currently ' . $this->serverUploadLimit() . '). Try a smaller file.',
                'favicon.max' => 'The favicon is too big. Please use a file up to 1 MB.',
            ],
        );
    }
}
