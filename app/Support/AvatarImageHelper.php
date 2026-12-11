<?php

namespace App\Support;

use GdImage;
use Illuminate\Support\Facades\Storage;

class AvatarImageHelper
{
    public const THUMB_SIZE = 96;

    /**
     * Build the relative thumbnail path for a stored avatar path.
     */
    public static function thumbPath(string $avatarPath): string
    {
        $filename = pathinfo($avatarPath, PATHINFO_FILENAME);

        return 'avatars/thumbs/'.$filename.'.webp';
    }

    /**
     * Return the optimized thumbnail path if available, generating it once if needed.
     */
    public static function resolveThumbPath(string $avatarPath): string
    {
        return self::ensureThumbnail($avatarPath) ?? $avatarPath;
    }

    /**
     * Generate a lightweight square WebP thumbnail on the public disk if missing.
     */
    public static function ensureThumbnail(string $avatarPath, int $size = self::THUMB_SIZE): ?string
    {
        $disk = Storage::disk('public');
        $thumbPath = self::thumbPath($avatarPath);

        if ($disk->exists($thumbPath)) {
            return $thumbPath;
        }

        if (! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            return null;
        }

        if (! $disk->exists($avatarPath)) {
            return null;
        }

        try {
            $bytes = $disk->get($avatarPath);
            if ($bytes === null || $bytes === '') {
                return null;
            }

            $src = @imagecreatefromstring($bytes);
            if (! $src instanceof GdImage) {
                return null;
            }

            $src = self::normalizeExifOrientation($src, $bytes);

            $width = imagesx($src);
            $height = imagesy($src);
            if ($width <= 0 || $height <= 0) {
                return null;
            }

            $cropSize = min($width, $height);
            $srcX = (int) floor(($width - $cropSize) / 2);
            $srcY = (int) floor(($height - $cropSize) / 2);

            $dst = imagecreatetruecolor($size, $size);
            if (! $dst instanceof GdImage) {
                return null;
            }

            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
            imagefilledrectangle($dst, 0, 0, $size, $size, $transparent);

            imagecopyresampled($dst, $src, 0, 0, $srcX, $srcY, $size, $size, $cropSize, $cropSize);

            ob_start();
            $encoded = imagewebp($dst, null, 82);
            $webpBytes = ob_get_clean();

            unset($src, $dst);

            if (! $encoded || $webpBytes === false || $webpBytes === '') {
                return null;
            }

            $disk->put($thumbPath, $webpBytes);

            return $thumbPath;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Delete both the original avatar and its generated thumbnail if present.
     */
    public static function deleteAvatarWithThumb(?string $avatarPath): void
    {
        if (! $avatarPath) {
            return;
        }

        $disk = Storage::disk('public');
        $disk->delete($avatarPath);

        $thumbPath = self::thumbPath($avatarPath);
        if ($disk->exists($thumbPath)) {
            $disk->delete($thumbPath);
        }
    }

    /**
     * Rotate JPEG image resources according to EXIF orientation when present.
     */
    private static function normalizeExifOrientation(GdImage $image, string $bytes): GdImage
    {
        if (! function_exists('exif_read_data') || ! str_starts_with($bytes, "\xFF\xD8")) {
            return $image;
        }

        try {
            $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
            $orientation = (int) ($exif['Orientation'] ?? 1);

            $angle = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $rotated = imagerotate($image, $angle, 0);
                if ($rotated instanceof GdImage) {
                    return $rotated;
                }
            }
        } catch (\Throwable) {
            // Keep original orientation if EXIF cannot be parsed.
        }

        return $image;
    }
}
