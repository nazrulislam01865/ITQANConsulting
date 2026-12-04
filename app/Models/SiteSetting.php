<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_name',
        'mark_text',
        'logo_path',
        'pronunciation_audio_path',
        'tagline',
        'email',
        'address',
        'description',
        'primary_cta_text',
        'primary_cta_route',
        'footer_bottom_left',
        'copyright',
    ];

    /** Shipped defaults (in public/), shown while nothing is uploaded in Site Settings. */
    public const DEFAULT_LOGO = 'images/landing/logo.webp';

    public const DEFAULT_PRONUNCIATION_AUDIO = 'audio/itqan-consulting-english.mp3';

    public static function current(): ?self
    {
        return self::query()->first();
    }

    public static function defaultLogoUrl(): ?string
    {
        return is_file(public_path(self::DEFAULT_LOGO)) ? asset(self::DEFAULT_LOGO) : null;
    }

    public static function defaultPronunciationAudioUrl(): ?string
    {
        return is_file(public_path(self::DEFAULT_PRONUNCIATION_AUDIO)) ? asset(self::DEFAULT_PRONUNCIATION_AUDIO) : null;
    }

    public function logoUrl(): ?string
    {
        return $this->publicUrl($this->logo_path);
    }

    /** The uploaded pronunciation clip, or null when none is saved (or its file is gone). */
    public function pronunciationAudioUrl(): ?string
    {
        return $this->publicUrl($this->pronunciation_audio_path);
    }

    private function publicUrl(?string $storedPath): ?string
    {
        if (! $storedPath) {
            return null;
        }

        $path = ltrim($storedPath, '/');

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        if (Str::startsWith($path, 'storage/')) {
            $storagePath = Str::after($path, 'storage/');
            return Storage::disk('public')->exists($storagePath) ? asset($path) : null;
        }

        if (Str::startsWith($path, 'uploads/')) {
            return file_exists(public_path($path)) ? asset($path) : null;
        }

        return Storage::disk('public')->exists($path) ? asset('storage/'.$path) : null;
    }
}
