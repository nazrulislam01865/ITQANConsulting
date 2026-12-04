<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\FriendlyUploadMessages;
use App\Models\HomeSection;
use Illuminate\Foundation\Http\FormRequest;

class HomeSectionRequest extends FormRequest
{
    use FriendlyUploadMessages;

    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $image = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb];

        return [
            'label' => ['nullable', 'string', 'max:120'],
            'title' => ['nullable', 'string', 'max:1200'],
            'lead' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'button_text' => ['nullable', 'string', 'max:80'],
            'button_route' => ['nullable', 'string', 'max:80'],
            'button_url' => ['nullable', 'string', 'max:255'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'founder_image' => $image,
            'qr_image' => $image,
            'images' => ['nullable', 'array'],
            'images.*' => $image,
            // "Remove image" tick boxes, keyed like images[]. A new upload in the same save wins.
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        $fields = [
            'founder_image' => 'founder photo',
            'qr_image' => 'QR code image',
        ];

        $section = $this->route('section');
        if ($section instanceof HomeSection) {
            $definition = config('landing.sections.' . $section->section_key, []);
            $sectionName = trim((string) preg_replace('/\s*\(.*?\)\s*/', ' ', (string) ($definition['admin_title'] ?? $section->admin_title)));

            foreach ($definition['fields'] ?? [] as $key => $field) {
                if (($field['type'] ?? null) === 'image' && str_starts_with($key, 'settings.')) {
                    $fields['images.' . substr($key, 9)] = trim($sectionName . ' ' . $this->plainFieldName($field['label']));
                }
            }
        }

        // Any other image key falls back to a general name.
        $fields['images.*'] = 'image';

        return $this->uploadMessages($fields);
    }
}
