<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Insight extends Model
{
    /** Categories shown as filter buttons on the Insights page. */
    public const CATEGORIES = ['News', 'Trends', 'Articles'];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'topic',
        'reading_minutes',
        'excerpt',
        'body',
        'image_path',
        'default_image_path',
        'is_featured',
        'is_active',
        'published_on',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'reading_minutes' => 'integer',
            'published_on' => 'date',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderByDesc('is_featured')
            ->orderByDesc('published_on')
            ->orderByDesc('id');
    }

    /** The image shown on the site: the admin upload, else the story's default. */
    public function imageUrl(): ?string
    {
        return $this->uploadedImageUrl() ?? $this->defaultImageUrl() ?? MediaUrl::placeholder();
    }

    public function uploadedImageUrl(): ?string
    {
        return MediaUrl::for($this->image_path);
    }

    public function defaultImageUrl(): ?string
    {
        return MediaUrl::for($this->default_image_path);
    }

    /**
     * The body is plain text: a line starting with "## " is a heading,
     * every other non-empty line is a paragraph.
     *
     * @return array<int,array{type:string,text:string}>
     */
    public function bodyBlocks(): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $this->body) ?: [];
        $blocks = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $blocks[] = str_starts_with($line, '## ')
                ? ['type' => 'heading', 'text' => trim(substr($line, 3))]
                : ['type' => 'paragraph', 'text' => $line];
        }

        return $blocks;
    }
}
