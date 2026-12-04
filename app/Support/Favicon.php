<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class Favicon
{
    /** @var array<int,string> */
    public const FILES = [
        'favicon.ico',
        'favicon.png',
        'favicon.webp',
        'favicon.jpg',
        'favicon.jpeg',
    ];

    /** @var array<int,string> */
    public const ALLOWED_EXTENSIONS = ['ico', 'png', 'webp', 'jpg', 'jpeg'];

    /** Shipped ITQAN icons (see public/icons/README.md). Used until a favicon is uploaded in Site Settings. */
    public const DEFAULT_ICO = 'icons/favicon.ico';

    public const DEFAULT_PNG = 'icons/favicon-32x32.png';

    public const DEFAULT_APPLE_TOUCH = 'icons/apple-touch-icon.png';

    /**
     * The <link> tags for the page head: the uploaded favicon if there is one, otherwise the shipped ITQAN icons.
     *
     * @return array<int,array{rel:string,href:string,type?:string,sizes?:string}>
     */
    public static function links(): array
    {
        if ($uploaded = self::current()) {
            $href = asset($uploaded['path']) . '?v=' . $uploaded['version'];
            $links = [
                ['rel' => 'icon', 'href' => $href, 'type' => $uploaded['type']],
                ['rel' => 'shortcut icon', 'href' => $href, 'type' => $uploaded['type']],
            ];

            // iPhones cannot use .ico for the home screen icon; they fall back to a page snapshot.
            if ($uploaded['type'] !== 'image/x-icon') {
                $links[] = ['rel' => 'apple-touch-icon', 'href' => $href];
            }

            return $links;
        }

        $links = [];
        foreach ([
            [self::DEFAULT_ICO, 'icon', 'image/x-icon', '16x16 32x32 48x48'],
            [self::DEFAULT_PNG, 'icon', 'image/png', '32x32'],
            [self::DEFAULT_APPLE_TOUCH, 'apple-touch-icon', null, '180x180'],
        ] as [$path, $rel, $type, $sizes]) {
            if (is_file(public_path($path))) {
                $links[] = array_filter([
                    'rel' => $rel,
                    'href' => asset($path) . '?v=' . filemtime(public_path($path)),
                    'type' => $type,
                    'sizes' => $sizes,
                ]);
            }
        }

        return $links;
    }

    public static function defaultUrl(): ?string
    {
        return is_file(public_path(self::DEFAULT_PNG)) ? asset(self::DEFAULT_PNG) : null;
    }

    /** Clear the uploaded favicon so the shipped ITQAN icon is used again. */
    public static function restoreDefault(): void
    {
        self::deleteExistingFiles();
        self::writeBlankIcoFallback();
    }

    /**
     * @return array{path:string,type:string,version:int,size:int}|null
     */
    public static function current(): ?array
    {
        foreach (self::FILES as $fileName) {
            $absolutePath = public_path($fileName);

            if (! is_file($absolutePath) || filesize($absolutePath) <= 0) {
                continue;
            }

            return [
                'path' => $fileName,
                'type' => self::contentTypeFor($fileName),
                'version' => filemtime($absolutePath) ?: time(),
                'size' => filesize($absolutePath) ?: 0,
            ];
        }

        return null;
    }

    public static function store(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('Please upload a valid favicon file: .ico, .png, .webp, .jpg, or .jpeg.');
        }

        self::deleteExistingFiles();

        $fileName = 'favicon.'.$extension;
        $file->move(public_path(), $fileName);

        if ($extension !== 'ico') {
            self::writeBlankIcoFallback();
        }

        return $fileName;
    }

    public static function deleteExistingFiles(): void
    {
        foreach (self::FILES as $fileName) {
            $path = public_path($fileName);

            if (is_file($path)) {
                File::delete($path);
            }
        }
    }

    public static function writeBlankIcoFallback(): void
    {
        File::put(public_path('favicon.ico'), '');
    }

    private static function contentTypeFor(string $fileName): string
    {
        return match (strtolower(pathinfo($fileName, PATHINFO_EXTENSION))) {
            'ico' => 'image/x-icon',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'jpg', 'jpeg' => 'image/jpeg',
            default => 'image/x-icon',
        };
    }
}
