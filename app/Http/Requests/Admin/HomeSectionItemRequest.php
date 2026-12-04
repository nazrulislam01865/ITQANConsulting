<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\FriendlyUploadMessages;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomeSectionItemRequest extends FormRequest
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
            'item_type' => ['required', 'string', Rule::in(array_merge([
                'chip',
                'button',
                'social_link',
                'ticker',
                'paragraph',
                'card',
                'service_card',
                'step',
                'problem',
                'testimonial',
                'value',
                'work',
            ], $this->landingItemTypes()))],
            'badge' => ['nullable', 'string', 'max:80'],
            'title' => ['nullable', 'string', 'max:300'],
            'text' => ['nullable', 'string', 'max:2000'],
            'subtitle' => ['nullable', 'string', 'max:300'],
            'button_text' => ['nullable', 'string', 'max:80'],
            'button_route' => ['nullable', 'string', 'max:80'],
            'button_url' => ['nullable', 'string', 'max:255'],
            'button_class' => ['nullable', 'string', 'max:50'],
            'settings' => ['nullable', 'array'],
            'settings.*' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb],
            // "Remove image" tick box. A new upload in the same save wins.
            'remove_image' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        $type = (string) $this->input('item_type');
        $name = 'image';

        foreach (config('landing.sections', []) as $section) {
            $label = $section['items'][$type]['fields']['image']['label'] ?? null;
            if ($label) {
                $name = $this->plainFieldName($label);
                break;
            }
        }

        return $this->uploadMessages(['image' => $name]);
    }

    /**
     * Item types used by the new home page sections (config/landing.php).
     *
     * @return array<int,string>
     */
    private function landingItemTypes(): array
    {
        return collect(config('landing.sections', []))
            ->flatMap(fn (array $section): array => array_keys($section['items'] ?? []))
            ->unique()
            ->values()
            ->all();
    }
}
