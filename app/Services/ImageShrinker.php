<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Shrinks uploaded photos before they are stored: scales anything larger than $maxSide down
 * (keeping the aspect ratio), re-encodes it at a lower quality, and honours the camera's
 * rotation. Files that are not raster images (PDF, SVG, ICO) are stored unchanged, and the
 * original is kept if shrinking would not make it smaller.
 */
class ImageShrinker
{
    public const MAX_SIDE = 1600;
    public const QUALITY = 80;

    /**
     * Store the upload under $dir (same signature idea as UploadedFile::store / storeAs).
     * Returns the stored path relative to the disk.
     */
    public static function store(UploadedFile $file, string $dir, ?string $name = null, string $disk = 'public', int $maxSide = self::MAX_SIDE, int $quality = self::QUALITY): string
    {
        $dir = trim($dir, '/');
        $name ??= $file->hashName();

        $shrunk = self::shrink($file->getRealPath(), (string) $file->getMimeType(), $maxSide, $quality);
        if ($shrunk === null) {
            return $file->storeAs($dir, $name, $disk);
        }

        $path = $dir.'/'.$name;
        Storage::disk($disk)->put($path, $shrunk);

        return $path;
    }

    /**
     * @return string|null encoded bytes, or null when the file should be stored as it is
     */
    public static function shrink(string $path, string $mime, int $maxSide = self::MAX_SIDE, int $quality = self::QUALITY): ?string
    {
        if (! extension_loaded('gd') || ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return null;
        }

        $originalSize = @filesize($path);
        $info = @getimagesize($path);
        if ($originalSize === false || ! $info) {
            return null;
        }

        [$width, $height] = $info;
        // Guard against decompression bombs (a tiny file that expands to a huge bitmap).
        if ($width * $height > 50_000_000) {
            return null;
        }

        // A decoded photo takes ~4 bytes per pixel, plus the scaled copy. Make room for big phone photos.
        $needed = (int) ceil($width * $height * 4 * 2.5 / 1048576) + 64;
        $limit = self::memoryLimitMb();
        if ($limit !== null && $limit < $needed) {
            @ini_set('memory_limit', $needed.'M');
        }

        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
        };
        if (! $image) {
            return null;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $image = self::applyOrientation($image, $path);
            $width = imagesx($image);
            $height = imagesy($image);
        }

        $scale = min(1, $maxSide / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            if ($resized) {
                $image = $resized;
            }
        }

        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($image, null, $quality),
            'image/png' => self::encodePng($image),
            'image/webp' => imagewebp($image, null, $quality),
        };
        $encoded = (string) ob_get_clean();

        return $encoded !== '' && strlen($encoded) < $originalSize ? $encoded : null;
    }

    /** Current PHP memory limit in MB, or null when unlimited. */
    private static function memoryLimitMb(): ?int
    {
        $raw = trim((string) ini_get('memory_limit'));
        if ($raw === '' || $raw === '-1') {
            return null;
        }
        $value = (int) $raw;

        return match (strtoupper(substr($raw, -1))) {
            'G' => $value * 1024,
            'K' => intdiv($value, 1024),
            'M' => $value,
            default => intdiv($value, 1048576),
        };
    }

    private static function encodePng(\GdImage $image): void
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagepng($image, null, 8);
    }

    private static function applyOrientation(\GdImage $image, string $path): \GdImage
    {
        $exif = @exif_read_data($path);
        $rotate = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($rotate !== 0) {
            $rotated = imagerotate($image, $rotate, 0);
            if ($rotated) {
                return $rotated;
            }
        }

        return $image;
    }
}
