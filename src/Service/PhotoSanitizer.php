<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class PhotoSanitizer
{
    public function sanitize(UploadedFile $file, string $targetPath, string $mimeType): void
    {
        $contents = file_get_contents($file->getPathname());
        if (false === $contents) {
            throw new PhotoSanitizationException('The uploaded image could not be read.');
        }

        $image = imagecreatefromstring($contents);
        if (!$image instanceof \GdImage) {
            throw new PhotoSanitizationException('The uploaded image could not be decoded.');
        }

        try {
            if ('image/jpeg' === $mimeType) {
                $this->applyExifOrientation($image, $file->getPathname());
            }

            if ('image/png' === $mimeType || 'image/webp' === $mimeType) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }

            $directory = dirname($targetPath);
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new PhotoSanitizationException('The photo directory could not be created.');
            }

            try {
                $written = match ($mimeType) {
                    'image/jpeg' => imagejpeg($image, $targetPath, 90),
                    'image/png' => imagepng($image, $targetPath, 6),
                    'image/webp' => imagewebp($image, $targetPath, 85),
                    default => throw new PhotoSanitizationException('The uploaded image format is not supported.'),
                };
            } catch (PhotoSanitizationException $exception) {
                if (is_file($targetPath)) {
                    @unlink($targetPath);
                }

                throw $exception;
            }

            if (!$written) {
                if (is_file($targetPath)) {
                    @unlink($targetPath);
                }

                throw new PhotoSanitizationException('The uploaded image could not be sanitized.');
            }
        } finally {
            imagedestroy($image);
        }
    }

    private function applyExifOrientation(\GdImage &$image, string $path): void
    {
        $metadata = @exif_read_data($path, 'IFD0', true);
        $orientation = (int) ($metadata['IFD0']['Orientation'] ?? 1);

        if (in_array($orientation, [2, 4], true)) {
            imageflip($image, 2 === $orientation ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };
        if (0 !== $angle) {
            $rotated = imagerotate($image, $angle, 0);
            if (!$rotated instanceof \GdImage) {
                throw new PhotoSanitizationException('The photo orientation could not be corrected.');
            }

            imagedestroy($image);
            $image = $rotated;
        }

        if (in_array($orientation, [5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }
    }
}
