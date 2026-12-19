<?php

namespace Gamino\Panel\Modules\Media\Services;

use GdImage;

class ImageResizer
{
    public function isSupported(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    /**
     * @return array{width: int, height: int}|null
     */
    public function getDimensions(string $binary): ?array
    {
        $info = @getimagesizefromstring($binary);

        if ($info === false) {
            return null;
        }

        return [
            'width' => (int) $info[0],
            'height' => (int) $info[1],
        ];
    }

    /**
     * Resize raw image binary using GD (also strips EXIF metadata by re-encoding).
     *
     * @return array{binary: string, width: int, height: int, mime_type: string, extension: string, size: int}|null
     */
    public function resizeBinary(
        string $binary,
        string $sourceMime,
        int $targetWidth,
        int $targetHeight,
        string $mode = 'contain',
        int $quality = 84,
        ?string $outputFormat = null,
    ): ?array {
        if (! $this->isSupported() || $targetWidth <= 0 || $targetHeight <= 0) {
            return null;
        }

        $source = @imagecreatefromstring($binary);

        if (! $source instanceof GdImage) {
            return null;
        }

        $srcWidth = imagesx($source);
        $srcHeight = imagesy($source);

        if ($srcWidth <= 0 || $srcHeight <= 0) {
            imagedestroy($source);

            return null;
        }

        if ($mode === 'cover') {
            $dstWidth = min($targetWidth, $srcWidth);
            $dstHeight = min($targetHeight, $srcHeight);
            $scale = max($dstWidth / $srcWidth, $dstHeight / $srcHeight);
            $cropWidth = (int) round($dstWidth / $scale);
            $cropHeight = (int) round($dstHeight / $scale);
            $srcX = (int) floor(($srcWidth - $cropWidth) / 2);
            $srcY = (int) floor(($srcHeight - $cropHeight) / 2);
        } else {
            $scale = min($targetWidth / $srcWidth, $targetHeight / $srcHeight, 1.0);
            $dstWidth = max(1, (int) round($srcWidth * $scale));
            $dstHeight = max(1, (int) round($srcHeight * $scale));
            $cropWidth = $srcWidth;
            $cropHeight = $srcHeight;
            $srcX = 0;
            $srcY = 0;
        }

        $canvas = imagecreatetruecolor($dstWidth, $dstHeight);

        if (! $canvas instanceof GdImage) {
            imagedestroy($source);

            return null;
        }

        $resolvedFormat = $this->resolveOutputFormat($sourceMime, $outputFormat);

        if (in_array($resolvedFormat, ['png', 'webp', 'gif'], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $dstWidth, $dstHeight, $transparent);
        }

        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            $dstWidth,
            $dstHeight,
            $cropWidth,
            $cropHeight,
        );

        $encoded = $this->encode($canvas, $resolvedFormat, $quality);

        imagedestroy($source);
        imagedestroy($canvas);

        if ($encoded === null) {
            return null;
        }

        return [
            'binary' => $encoded['binary'],
            'width' => $dstWidth,
            'height' => $dstHeight,
            'mime_type' => $encoded['mime_type'],
            'extension' => $encoded['extension'],
            'size' => strlen($encoded['binary']),
        ];
    }

    private function resolveOutputFormat(string $sourceMime, ?string $outputFormat): string
    {
        if ($outputFormat !== null) {
            $normalized = strtolower($outputFormat);

            if ($normalized === 'webp' && function_exists('imagewebp')) {
                return 'webp';
            }

            if (in_array($normalized, ['jpg', 'jpeg', 'png', 'gif'], true)) {
                return $normalized === 'jpeg' ? 'jpg' : $normalized;
            }
        }

        return match (strtolower($sourceMime)) {
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => function_exists('imagewebp') ? 'webp' : 'png',
            default => 'jpg',
        };
    }

    /**
     * @return array{binary: string, mime_type: string, extension: string}|null
     */
    private function encode(GdImage $image, string $format, int $quality): ?array
    {
        $clampedQuality = max(10, min(100, $quality));

        ob_start();
        $ok = match ($format) {
            'png' => imagepng($image, null, (int) round((100 - $clampedQuality) / 11)),
            'gif' => imagegif($image),
            'webp' => function_exists('imagewebp') ? imagewebp($image, null, $clampedQuality) : imagepng($image),
            default => imagejpeg($image, null, $clampedQuality),
        };
        $binary = ob_get_clean();

        if (! $ok || ! is_string($binary)) {
            return null;
        }

        return [
            'binary' => $binary,
            'mime_type' => match ($format) {
                'png' => 'image/png',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            },
            'extension' => $format,
        ];
    }
}
