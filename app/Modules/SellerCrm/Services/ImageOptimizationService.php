<?php

namespace App\Modules\SellerCrm\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    private const MAX_FULL_WIDTH = 1600;

    private const MAX_THUMB_WIDTH = 640;

    private const WEBP_QUALITY = 82;

    /**
     * Optimize an uploaded image to WebP (full + thumbnail) on the public disk.
     * Falls back cleanly to standard file storage for non-image/PDF files.
     *
     * @return array{path: string, thumbnail_path: string}
     */
    public function storeOptimized(UploadedFile $file, string $directory): array
    {
        $mime = (string) $file->getMimeType();
        if (! str_starts_with($mime, 'image/') || ! function_exists('imagecreatefromstring') || ! function_exists('imagewebp')) {
            $stored = $file->store($directory, 'public');

            return [
                'path' => '/storage/'.$stored,
                'thumbnail_path' => '/storage/'.$stored,
            ];
        }

        $rawBytes = @file_get_contents($file->getRealPath());
        if ($rawBytes === false) {
            $stored = $file->store($directory, 'public');

            return [
                'path' => '/storage/'.$stored,
                'thumbnail_path' => '/storage/'.$stored,
            ];
        }

        $source = @imagecreatefromstring($rawBytes);
        if (! $source) {
            $stored = $file->store($directory, 'public');

            return [
                'path' => '/storage/'.$stored,
                'thumbnail_path' => '/storage/'.$stored,
            ];
        }

        $source = $this->fixExifOrientation($source, $file->getRealPath(), $mime);
        imagepalettetotruecolor($source);
        imagealphablending($source, true);
        imagesavealpha($source, true);

        $uuid = (string) Str::uuid();
        $cleanDir = trim($directory, '/');
        $fullRel = "{$cleanDir}/{$uuid}.webp";
        $thumbRel = "{$cleanDir}/{$uuid}_thumb.webp";

        $fullResized = $this->resizeToMaxWidth($source, self::MAX_FULL_WIDTH);
        $thumbResized = $this->resizeToMaxWidth($source, self::MAX_THUMB_WIDTH);

        $this->saveWebpToPublicDisk($fullResized, $fullRel);
        $this->saveWebpToPublicDisk($thumbResized, $thumbRel);

        return [
            'path' => '/storage/'.$fullRel,
            'thumbnail_path' => '/storage/'.$thumbRel,
        ];
    }

    private function resizeToMaxWidth(\GdImage $image, int $maxWidth): \GdImage
    {
        $origW = imagesx($image);
        $origH = imagesy($image);

        if ($origW <= $maxWidth || $origW <= 0 || $origH <= 0) {
            return $image;
        }

        $newW = $maxWidth;
        $newH = (int) round(($origH / $origW) * $newW);

        $dst = imagecreatetruecolor($newW, $newH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $image, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        return $dst;
    }

    private function saveWebpToPublicDisk(\GdImage $image, string $relativePath): void
    {
        ob_start();
        imagewebp($image, null, self::WEBP_QUALITY);
        $webpData = ob_get_clean();

        if (is_string($webpData) && $webpData !== '') {
            Storage::disk('public')->put($relativePath, $webpData);
        }
    }

    private function fixExifOrientation(\GdImage $image, string $filePath, string $mime): \GdImage
    {
        if (! str_contains($mime, 'jpeg') && ! str_contains($mime, 'jpg')) {
            return $image;
        }
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($filePath);
        $orientation = $exif['Orientation'] ?? null;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
