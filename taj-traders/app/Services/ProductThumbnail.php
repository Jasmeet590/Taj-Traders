<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

class ProductThumbnail
{
    public static function path(string $filename): string
    {
        return 'product-thumbnails/'.$filename.'.webp';
    }

    public static function ensureExists(string $filename): ?string
    {
        $disk = Storage::disk('public');
        $sourcePath = 'products/'.$filename;
        $thumbnailPath = self::path($filename);

        if (! $disk->exists($sourcePath)) {
            return null;
        }
        if ($disk->exists($thumbnailPath)) {
            return $thumbnailPath;
        }
        if (! function_exists('imagewebp')) {
            return $sourcePath;
        }

        try {
            $source = @imagecreatefromstring($disk->get($sourcePath));
            if (! $source) {
                return $sourcePath;
            }
            $scale = min(1, 600 / max(imagesx($source), imagesy($source)));
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));
            $target = imagecreatetruecolor($width, $height);
            if (! $target) {
                imagedestroy($source);
                return $sourcePath;
            }
            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
            imagecopyresampled($target, $source, 0, 0, 0, 0, $width, $height, imagesx($source), imagesy($source));
            ob_start();
            $encoded = imagewebp($target, null, 75);
            $contents = ob_get_clean();
            imagedestroy($target);
            imagedestroy($source);

            if ($encoded && $contents !== false && $contents !== '' && $disk->put($thumbnailPath, $contents)) {
                return $thumbnailPath;
            }
        } catch (\Throwable $exception) {
            report($exception);
        }

        return $sourcePath;
    }
}
