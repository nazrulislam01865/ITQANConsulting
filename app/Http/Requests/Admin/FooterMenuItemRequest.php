<?php

namespace App\Http\Requests\Admin;

use App\Models\FooterMenuItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * One footer link: its group, label and where it goes. Choosing "New group"
 * with a name creates that group; an existing group keeps its title.
 */
class FooterMenuItemRequest extends FormRequest
{
    public const NEW_GROUP = '__new';

    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $key = (string) $this->input('group_key');

        if ($key === self::NEW_GROUP) {
            $title = trim((string) $this->input('new_group'));
            $this->merge(['group_key' => Str::slug($title) ?: null, 'group_title' => $title]);

            return;
        }

        $title = FooterMenuItem::query()->where('group_key', $key)->value('group_title');
        $this->merge(['group_title' => $title ?: Str::headline($key)]);
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'group_key' => ['required', 'string', 'max:50'],
            'group_title' => ['required', 'string', 'max:80'],
            'new_group' => ['nullable', 'string', 'max:80'],
            'label' => ['required', 'string', 'max:100'],
            'url' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return [
            'group_key.required' => 'Please type a name for the new group.',
            'url.required' => 'Please enter where the link goes, for example /#services, /insights or https://...',
        ];
    }
}
