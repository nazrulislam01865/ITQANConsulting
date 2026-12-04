<?php

namespace App\Support;

/**
 * Shared facts about admin uploads, used by the request classes (server
 * messages) and by the media field partial (the same checks in the browser).
 */
class AdminUpload
{
    /** Largest image or audio file the admin accepts (5 MB). */
    public const MAX_KB = 5120;

    /** Largest file PHP on this server accepts: the smaller of upload_max_filesize and post_max_size. */
    public static function serverLimitBytes(): ?int
    {
        $bytes = array_filter([
            self::iniBytes((string) ini_get('upload_max_filesize')),
            self::iniBytes((string) ini_get('post_max_size')),
        ]);

        return $bytes ? min($bytes) : null;
    }

    /** e.g. "2 MB". */
    public static function serverLimitLabel(): string
    {
        $bytes = self::serverLimitBytes();

        return $bytes === null ? 'unknown' : self::sizeLabel($bytes);
    }

    public static function sizeLabel(int $bytes): string
    {
        $mb = $bytes / 1048576;

        return $mb >= 1
            ? rtrim(rtrim(number_format($mb, 1, '.', ''), '0'), '.') . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    /** "Background photo (also shown while the video loads)" -> "background photo". */
    public static function plainName(string $label): string
    {
        $label = trim((string) preg_replace('/\s*\(.*?\)\s*/', ' ', $label));

        return $label === '' ? 'file' : lcfirst($label);
    }

    /** "Hero (top banner)" -> "Hero". */
    public static function plainTitle(string $title): string
    {
        return trim((string) preg_replace('/\s*\(.*?\)\s*/', ' ', $title));
    }

    private static function iniBytes(string $value): int
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }

        $number = (float) $value;

        return (int) match (strtolower(substr($value, -1))) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
