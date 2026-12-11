<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/**
 * An uploaded image must have the shape the page is designed for, so it is
 * shown without being cropped or stretched. A small difference (about 2%)
 * is allowed; exporting at 1599 x 1000 should not fail.
 */
class ImageRatio implements ValidationRule
{
    public function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly string $name,
        private readonly string $ratioLabel,
    ) {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            return;
        }

        $size = @getimagesize($value->getRealPath());

        if (! $size || $size[0] < 1 || $size[1] < 1) {
            return; // the "image" rule reports this
        }

        $wanted = $this->width / $this->height;
        $actual = $size[0] / $size[1];

        if (abs($actual - $wanted) / $wanted > 0.02) {
            $fail("The {$this->name} is {$size[0]} × {$size[1]} px. Please upload one that is {$this->width} × {$this->height} px (ratio {$this->ratioLabel}) so it is not cropped or stretched.");
        }
    }
}
