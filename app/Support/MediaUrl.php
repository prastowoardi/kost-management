<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaUrl
{
    /**
     * Resolve a stored media path across local (public) and cloud (s3 / Cloudflare R2) disks.
     */
    public static function resolve(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $defaultDisk = config('filesystems.default', 'public');

        if ($defaultDisk === 's3') {
            return Storage::disk('s3')->url($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->url($path);
        }

        if (filled(config('filesystems.disks.s3.bucket')) && filled(config('filesystems.disks.s3.key'))) {
            return Storage::disk('s3')->url($path);
        }

        return Storage::url($path);
    }

    /**
     * Normalize Indonesian phone numbers (e.g. 0812... -> 62812...) for wa.me links.
     */
    public static function waNumber(?string $phone): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }
}
