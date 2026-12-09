<?php

namespace App\Libraries;

/**
 * Compresses an uploaded JPEG, PNG or WebP in place.
 *
 * The upload validation already limits the file to 10 MB, but a phone photo
 * can still be 4000 px wide. Resizing to a sensible display size and
 * re-encoding cuts storage and page weight without rejecting the upload.
 * Failures are deliberately silent: the original file is kept and the upload
 * still succeeds.
 */
class ImageOptimizer
{
    public static function optimize(string $path, int $maxDimension = 1280, int $quality = 82): bool
    {
        if (! is_file($path) || ! is_writable($path) || ! function_exists('imagecreatefromstring')) {
            return false;
        }

        $info = @getimagesize($path);
        if ($info === false) {
            return false;
        }

        [$width, $height, $type] = $info;
        if ($width < 1 || $height < 1 || ! in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return false;
        }

        $size = (int) @filesize($path);
        if ($size > 0 && $size <= 160 * 1024 && max($width, $height) <= $maxDimension) {
            return true;
        }

        $data = @file_get_contents($path);
        if ($data === false) {
            return false;
        }

        $image = @imagecreatefromstring($data);
        if ($image === false) {
            return false;
        }

        if ($type === IMAGETYPE_JPEG) {
            $image = self::applyExifOrientation($image, $path);
        }

        $srcW = imagesx($image);
        $srcH = imagesy($image);
        $scale = min(1, $maxDimension / max($srcW, $srcH));
        $dstW = max(1, (int) round($srcW * $scale));
        $dstH = max(1, (int) round($srcH * $scale));

        $target = $image;
        if ($dstW !== $srcW || $dstH !== $srcH) {
            $target = imagecreatetruecolor($dstW, $dstH);
            if ($target === false) {
                imagedestroy($image);

                return false;
            }

            if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
                imagealphablending($target, false);
                imagesavealpha($target, true);
                $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
                imagefilledrectangle($target, 0, 0, $dstW, $dstH, $transparent);
            }

            imagecopyresampled($target, $image, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        }

        $tmp = $path . '.opt';

        // shortcut: re-encode in the original format. Converting a photo-like
        // PNG to JPEG would need a stored filename change, upgrade with a
        // database migration if PNG uploads stay large.
        $ok = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($target, $tmp, $quality),
            IMAGETYPE_PNG  => imagepng($target, $tmp, 9),
            IMAGETYPE_WEBP => function_exists('imagewebp') ? imagewebp($target, $tmp, $quality) : false,
            default        => false,
        };

        if ($target !== $image) {
            imagedestroy($target);
        }
        imagedestroy($image);

        if (! $ok || ! is_file($tmp)) {
            @unlink($tmp);

            return false;
        }

        $tmpSize = (int) @filesize($tmp);
        if ($size > 0 && $tmpSize >= $size && $dstW === $srcW && $dstH === $srcH) {
            @unlink($tmp);

            return false;
        }

        if (! @rename($tmp, $path)) {
            if (! @copy($tmp, $path)) {
                @unlink($tmp);

                return false;
            }
            @unlink($tmp);
        }

        return true;
    }

    /**
     * Rotate/flip a JPEG according to its EXIF orientation before resizing.
     * PHP's GD does not apply EXIF orientation when it decodes.
     */
    private static function applyExifOrientation($image, string $path)
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);

        if ($orientation < 2 || $orientation > 8) {
            return $image;
        }

        // shortcut: the rare mirrored cases (5 and 7) use a simple flip +
        // rotate; revisit if those devices show up in uploads.
        $rotated = $image;

        switch ($orientation) {
            case 2:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $rotated = imagerotate($image, 180, 0);
                break;
            case 4:
                imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                $rotated = imagerotate($image, -90, 0);
                break;
            case 6:
                $rotated = imagerotate($image, -90, 0);
                break;
            case 7:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                $rotated = imagerotate($image, 90, 0);
                break;
            case 8:
                $rotated = imagerotate($image, 90, 0);
                break;
        }

        if ($rotated !== false && $rotated !== $image) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
