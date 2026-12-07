<?php

namespace App\Support;

/**
 * Turns a stored media path into a public URL.
 *
 * - "images/..." files ship with the code in public/images (default media)
 * - full http(s) URLs are used as they are
 * - anything else was uploaded in /admin and lives on the "public" disk
 */
class MediaUrl
{
    /** Shown wherever an image has been removed (or was never added). */
    public const PLACEHOLDER = 'images/placeholder.webp';

    public static function placeholder(): string
    {
        return asset(self::PLACEHOLDER);
    }

    public static function for(?string $path): ?string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $path = ltrim($path, '/');

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/' . $path);
    }
}
