<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Re-saves an uploaded photo on the server: at most 2048px on the long side, and without any hidden
 * metadata (EXIF: GPS location, camera serial numbers…). Browsers already do this before upload, but
 * the server never trusts that. Animated GIFs are left as they are.
 */
class ImageSanitizer
{
    public const MAX_SIDE = 2048;

    /** Rewrites the uploaded file in place. Returns [width, height] or null if it isn't a readable photo. */
    public static function clean(UploadedFile $file): ?array
    {
        $path = $file->getRealPath();
        $info = @getimagesize($path);
        if (! $info || ($info[2] ?? null) === IMAGETYPE_GIF) {
            return $info ? [$info[0], $info[1]] : null;
        }
        $source = @imagecreatefromstring((string) file_get_contents($path));
        if (! $source) {
            return null;
        }
        // Photos from phones are often stored sideways with a "rotate me" tag; apply it before the tag is dropped.
        if (($info[2] ?? null) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($path)['Orientation'] ?? 1);
            $source = match ($orientation) {
                3 => imagerotate($source, 180, 0),
                6 => imagerotate($source, -90, 0),
                8 => imagerotate($source, 90, 0),
                default => $source,
            };
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, self::MAX_SIDE / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($source, (int) round($width * $scale), (int) round($height * $scale), IMG_BICUBIC);
            imagedestroy($source);
            $source = $resized;
            $width = imagesx($source);
            $height = imagesy($source);
        }
        $type = $info[2] ?? IMAGETYPE_JPEG;
        if ($type === IMAGETYPE_PNG) {
            imagesavealpha($source, true);
            imagepng($source, $path, 6);
        } elseif ($type === IMAGETYPE_WEBP && function_exists('imagewebp')) {
            imagewebp($source, $path, 85);
        } else {
            imagejpeg($source, $path, 86);
        }
        imagedestroy($source);
        clearstatcache(true, $path);

        return [$width, $height];
    }
}
