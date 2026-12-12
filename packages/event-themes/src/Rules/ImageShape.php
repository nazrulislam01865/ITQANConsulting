<?php

namespace Itqan\EventThemes\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * An uploaded image must have the shape its slot is designed for, so it is
 * not cropped or stretched. A small difference is allowed
 * (config('event-themes.images.tolerance'), 2% by default).
 */
class ImageShape implements ValidationRule
{
    public function __construct(private readonly int $width, private readonly int $height, private readonly string $name)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || $this->width < 1 || $this->height < 1) {
            return;
        }

        $size = @getimagesize($value->getRealPath());

        if (! $size || $size[0] < 1 || $size[1] < 1) {
            return; // the "image" rule reports this
        }

        $wanted = $this->width / $this->height;
        $actual = $size[0] / $size[1];

        if (abs($actual - $wanted) / $wanted > (float) config('event-themes.images.tolerance', 0.02)) {
            $fail("The {$this->name} is {$size[0]} × {$size[1]} px. Please upload one with the shape of {$this->width} × {$this->height} px, so it is not cropped or stretched.");
        }
    }
}
