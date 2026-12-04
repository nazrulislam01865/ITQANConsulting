<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\FriendlyUploadMessages;
use App\Models\Insight;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InsightRequest extends FormRequest
{
    use FriendlyUploadMessages;

    public function authorize(): bool
    {
        return $this->user()?->canAccessAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        $this->merge([
            'slug' => Str::slug($slug !== '' ? $slug : (string) $this->input('title')),
            'is_featured' => $this->boolean('is_featured'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $insight = $this->route('insight');

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:200', Rule::unique('insights', 'slug')->ignore($insight?->id)],
            'category' => ['required', Rule::in(Insight::CATEGORIES)],
            'topic' => ['nullable', 'string', 'max:120'],
            'reading_minutes' => ['nullable', 'integer', 'min:1', 'max:120'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'body' => ['nullable', 'string', 'max:30000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb],
            // "Remove image" tick box. A new upload in the same save wins.
            'remove_image' => ['nullable', 'boolean'],
            'published_on' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return $this->uploadMessages(['image' => 'story image']);
    }
}
