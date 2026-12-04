<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores admin uploads on the "public" disk (storage/app/public) and deletes
 * the file they replace. Default media that ships with the code
 * (public/images, public/audio) is never deleted.
 */
class ImageUploadService
{
    public function replace(?UploadedFile $file, ?string $oldPath, string $directory): ?string
    {
        if (! $file) {
            return $oldPath;
        }

        $this->delete($oldPath);

        return $file->store($directory, 'public');
    }

    /**
     * The "Remove" tick box in the admin: deletes the uploaded file (if it was
     * an upload) and returns the empty value to store in its place.
     */
    public function remove(?string $oldPath): ?string
    {
        $this->delete($oldPath);

        return null;
    }

    private function delete(?string $path): void
    {
        $path = ltrim(trim((string) $path), '/');

        if ($path === '' || $this->isShippedDefault($path)) {
            return;
        }

        if (Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function isShippedDefault(string $path): bool
    {
        return str_starts_with($path, 'images/')
            || str_starts_with($path, 'audio/')
            || str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://');
    }
}
