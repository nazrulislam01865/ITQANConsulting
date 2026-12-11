<?php

namespace App\Models;

use App\Support\MediaUrl;
use App\Support\StoryText;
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
        'banner_image_path',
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

    /** The banner uploaded for the story page, if any. */
    public function bannerImageUrl(): ?string
    {
        return MediaUrl::for($this->banner_image_path);
    }

    /**
     * The picture at the top of the story page: the banner, else the card
     * image. Never stretched: the banner is shown at its own 2:1 shape and the
     * card image at its own shape.
     *
     * @return array{url:string,is_banner:bool}
     */
    public function storyPageImage(): array
    {
        $banner = $this->bannerImageUrl();

        return $banner
            ? ['url' => $banner, 'is_banner' => true]
            : ['url' => $this->imageUrl(), 'is_banner' => false];
    }

    /**
     * The story text as safe HTML (see App\Support\StoryText).
     *
     * @param (callable(string):string)|null $text  changes the words only, for example to local digits
     */
    public function bodyHtml(?callable $text = null, bool $display = true): string
    {
        return StoryText::toHtml($this->body, $text, $display);
    }
}
