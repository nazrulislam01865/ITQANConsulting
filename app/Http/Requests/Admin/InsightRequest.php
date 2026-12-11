<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\FriendlyUploadMessages;
use App\Models\Insight;
use App\Rules\ImageRatio;
use App\Support\StoryText;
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
            // The editor sends HTML; it is kept as clean story lines (App\Support\StoryText).
            'body' => StoryText::normalise($this->input('body')),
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
            // Card image (lists): 1600 x 1000, ratio 8:5.
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb, new ImageRatio(1600, 1000, 'card image', '8:5')],
            // Banner (story page): 1600 x 800, ratio 2:1. Optional.
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . $this->maxUploadKb, new ImageRatio(1600, 800, 'banner image', '2:1')],
            // "Remove image" tick boxes. A new upload in the same save wins.
            'remove_image' => ['nullable', 'boolean'],
            'remove_banner_image' => ['nullable', 'boolean'],
            'published_on' => ['nullable', 'date'],
            'is_featured' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string,string> */
    public function messages(): array
    {
        return $this->uploadMessages(['image' => 'card image', 'banner_image' => 'banner image']);
    }
}
