<?php

namespace App\Services;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ImageProcessor
{
    /**
     * Returns [bytes, extension], or null when the file is not an image
     * (or is a skipped type like svg and gif).
     * Written for Intervention Image 4.
     */
    public function optimize(
        string $contents,
        ?string $format = null,
        ?int $quality = null,
        ?int $maxWidth = null
    ): ?array {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

        if (
            ! str_starts_with((string) $mime, 'image/')
            || in_array($mime, config('image-optimizer.skip_mimes', ['image/svg+xml', 'image/gif']), true)
        ) {
            return null;
        }

        $format   = strtolower($format ?? config('image-optimizer.format', 'webp'));
        $quality  = max(1, min(100, $quality ?? (int) config('image-optimizer.quality', 80)));
        $maxWidth = $maxWidth ?? (int) config('image-optimizer.max_width', 1920);

        if ($format === 'keep') {
            $format = match ($mime) {
                'image/png'  => 'png',
                'image/webp' => 'webp',
                default      => 'jpg',
            };
        }

        try {
            $image = ImageManager::usingDriver(Driver::class)->decodeBinary($contents);

            if ($maxWidth > 0 && $image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }

            [$bytes, $ext] = match ($format) {
                'webp'  => [(string) $image->encodeUsingFormat(Format::WEBP, quality: $quality), 'webp'],
                'png'   => [(string) $image->encodeUsingFormat(Format::PNG), 'png'],
                default => [(string) $image->encodeUsingFormat(Format::JPEG, quality: $quality), 'jpg'],
            };
        } catch (\Throwable $e) {
            report($e); // the real reason goes to storage/logs/laravel.log
            return null;
        }

        // Do not replace the original with a bigger file of the same format
        $sameFormat = $mime === 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
        if ($sameFormat && strlen($bytes) >= strlen($contents)) {
            return null;
        }

        return [$bytes, $ext];
    }
}
