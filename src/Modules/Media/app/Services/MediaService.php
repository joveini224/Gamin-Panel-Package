<?php

namespace Gamino\Panel\Modules\Media\Services;

use Gamino\Panel\Modules\Media\Models\Media;
use Gamino\Panel\Modules\Media\Models\MediaFolder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaService
{
    public function __construct(
        private readonly ImageResizer $resizer,
    ) {}

    /**
     * Securely validate, store, and register an uploaded file on the configured disk.
     *
     * @param  array{
     *     disk?: string|null,
     *     visibility?: string,
     *     folder_id?: int|null,
     *     uploaded_by?: int|null,
     *     alt?: string|null,
     *     directory?: string|null,
     *     generate_variants?: bool,
     * }  $options
     */
    public function upload(UploadedFile $file, array $options = []): Media
    {
        $this->assertValidFile($file, $options['type'] ?? null);

        $visibility = ($options['visibility'] ?? 'public') === 'private' ? 'private' : 'public';
        $disk = $options['disk'] ?? config("media.disks.{$visibility}", $visibility === 'private' ? 'local' : 'public');
        $uuid = (string) Str::uuid();
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $mimeType = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName());
        $baseDirectory = trim((string) ($options['directory'] ?? config('media.base_directory', 'media')), '/');
        $directory = $baseDirectory.'/'.now()->format('Y/m');
        $fileName = "{$uuid}.{$extension}";
        $fullPath = "{$directory}/{$fileName}";

        $binary = $file->get();
        $checksum = hash('sha256', $binary);
        $size = strlen($binary);

        Storage::disk($disk)->put($fullPath, $binary, ['visibility' => $visibility]);

        $meta = [];

        if (str_starts_with($mimeType, 'image/')) {
            $dimensions = $this->resizer->getDimensions($binary);

            if ($dimensions !== null) {
                $meta['width'] = $dimensions['width'];
                $meta['height'] = $dimensions['height'];
            }

            $shouldGenerateVariants = $options['generate_variants'] ?? (bool) config('media.image.auto_generate_variants', true);

            if ($shouldGenerateVariants) {
                $variants = $this->generateConfiguredVariants(
                    binary: $binary,
                    sourceMime: $mimeType,
                    disk: $disk,
                    visibility: $visibility,
                    directory: $directory,
                    uuid: $uuid,
                );

                if ($variants !== []) {
                    $meta['variants'] = $variants;
                }
            }
        }

        return Media::query()->create([
            'uuid' => $uuid,
            'folder_id' => $options['folder_id'] ?? null,
            'uploaded_by' => $options['uploaded_by'] ?? auth()->id(),
            'disk' => $disk,
            'visibility' => $visibility,
            'directory' => $directory,
            'file_name' => $fileName,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'extension' => $extension,
            'size' => $size,
            'checksum' => $checksum,
            'alt' => $options['alt'] ?? pathinfo($originalName, PATHINFO_FILENAME),
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    /**
     * Create or regenerate a resized variant for an existing image media item.
     */
    public function resize(
        Media $media,
        int $width,
        int $height,
        string $mode = 'contain',
        ?string $variantName = null,
        ?int $quality = null,
        ?string $format = null,
    ): Media {
        if (! $media->isImage()) {
            throw ValidationException::withMessages([
                'file' => __('media::media.errors.not_an_image'),
            ]);
        }

        $disk = Storage::disk($media->disk);
        $sourcePath = $media->path();

        if (! $disk->exists($sourcePath)) {
            abort(404, __('media::media.errors.file_not_found'));
        }

        $binary = $disk->get($sourcePath);
        $resolvedQuality = $quality ?? (int) config('media.image.default_quality', 84);
        $resolvedFormat = $format ?? ((bool) config('media.image.convert_to_webp', false) ? 'webp' : null);

        $resized = $this->resizer->resizeBinary(
            binary: $binary,
            sourceMime: $media->mime_type,
            targetWidth: $width,
            targetHeight: $height,
            mode: $mode,
            quality: $resolvedQuality,
            outputFormat: $resolvedFormat,
        );

        if ($resized === null) {
            throw ValidationException::withMessages([
                'file' => __('media::media.errors.resize_failed'),
            ]);
        }

        $name = $variantName ?: "{$width}x{$height}_{$mode}";
        $variantPath = trim($media->directory, '/')."/variants/{$name}/{$media->uuid}.{$resized['extension']}";

        $disk->put($variantPath, $resized['binary'], ['visibility' => $media->visibility]);

        $meta = $media->meta ?? [];
        $meta['variants'][$name] = [
            'path' => $variantPath,
            'width' => $resized['width'],
            'height' => $resized['height'],
            'size' => $resized['size'],
            'mime_type' => $resized['mime_type'],
            'mode' => $mode,
        ];

        $media->update(['meta' => $meta]);

        return $media->fresh();
    }

    /**
     * Stream a file inline (for indirect proxy links and signed URLs).
     */
    public function stream(Media $media, ?string $variant = null): StreamedResponse
    {
        return $this->buildStreamResponse($media, $variant, forceDownload: false);
    }

    /**
     * Force-download a file with safe security headers.
     */
    public function download(Media $media, ?string $variant = null): StreamedResponse
    {
        return $this->buildStreamResponse($media, $variant, forceDownload: true);
    }

    /**
     * Generate a time-limited expiring URL.
     */
    public function temporaryUrl(Media $media, ?int $minutes = null, ?string $variant = null, bool $download = false): string
    {
        return $media->temporaryUrl($minutes, $variant, $download);
    }

    /**
     * Generate an indirect proxy URL that hides physical storage details.
     */
    public function indirectUrl(Media $media, ?string $variant = null, bool $download = false): string
    {
        return $media->indirectUrl($variant, $download);
    }

    /**
     * Delete a media record (soft delete by default; force delete removes physical files and variants).
     */
    public function delete(Media $media, bool $force = false): void
    {
        if (! $force) {
            $media->delete();

            return;
        }

        $disk = Storage::disk($media->disk);
        $paths = [$media->path()];

        foreach ($media->variants() as $variant) {
            if (! empty($variant['path'])) {
                $paths[] = $variant['path'];
            }
        }

        $disk->delete(array_unique($paths));
        $media->forceDelete();
    }

    public function createFolder(string $name, ?int $parentId = null, ?int $userId = null): MediaFolder
    {
        $baseSlug = Str::slug($name) ?: Str::lower(Str::random(8));
        $slug = $baseSlug;
        $counter = 1;

        while (
            MediaFolder::query()
                ->where('parent_id', $parentId)
                ->where('slug', $slug)
                ->exists()
        ) {
            $counter++;
            $slug = "{$baseSlug}-{$counter}";
        }

        return MediaFolder::query()->create([
            'parent_id' => $parentId,
            'name' => trim($name),
            'slug' => $slug,
            'created_by' => $userId ?? auth()->id(),
        ]);
    }

    public function moveToFolder(Media $media, ?int $folderId): Media
    {
        $media->update(['folder_id' => $folderId]);

        return $media->fresh();
    }

    private function buildStreamResponse(Media $media, ?string $variant, bool $forceDownload): StreamedResponse
    {
        $disk = Storage::disk($media->disk);
        $path = $media->path($variant);

        if (! $disk->exists($path)) {
            abort(404, __('media::media.errors.file_not_found'));
        }

        $mimeType = $variant !== null
            ? (string) data_get($media->meta, "variants.{$variant}.mime_type", $media->mime_type)
            : $media->mime_type;

        $inlineAllowed = ! $forceDownload && (
            str_starts_with($mimeType, 'image/')
            || str_starts_with($mimeType, 'video/')
            || str_starts_with($mimeType, 'audio/')
            || $mimeType === 'application/pdf'
        );

        $disposition = $inlineAllowed ? 'inline' : 'attachment';
        $safeFilename = str_replace(['"', '\\', "\r", "\n"], '', $media->original_name);

        $headers = [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"{$safeFilename}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => $media->isPrivate()
                ? 'private, no-store, max-age=0'
                : 'public, max-age=86400',
        ];

        return $disk->response($path, $safeFilename, $headers, $disposition);
    }

    private function assertValidFile(UploadedFile $file, ?string $requiredType = null): void
    {
        $maxKb = (int) config('media.max_file_size_kb', 20480);

        if ($file->getSize() > ($maxKb * 1024)) {
            throw ValidationException::withMessages([
                'file' => __('media::media.errors.max_size', ['max' => $maxKb]),
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
        $blocked = array_map('strtolower', (array) config('media.blocked_extensions', []));
        $allowedExtensions = array_map('strtolower', (array) config('media.allowed_extensions', []));

        if ($extension === '' || in_array($extension, $blocked, true) || ! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'file' => __('media::media.errors.invalid_extension', ['extension' => $extension ?: '?']),
            ]);
        }

        $realMime = strtolower((string) $file->getMimeType());
        $allowedMimes = array_map('strtolower', (array) config('media.allowed_mimes', []));

        if ($realMime === '' || ! in_array($realMime, $allowedMimes, true)) {
            throw ValidationException::withMessages([
                'file' => __('media::media.errors.invalid_mime', ['mime' => $realMime ?: '?']),
            ]);
        }

        if ($requiredType !== null && $requiredType !== '') {
            $matches = match ($requiredType) {
                'image' => str_starts_with($realMime, 'image/'),
                'video' => str_starts_with($realMime, 'video/'),
                'audio' => str_starts_with($realMime, 'audio/'),
                'document' => ! str_starts_with($realMime, 'image/')
                    && ! str_starts_with($realMime, 'video/')
                    && ! str_starts_with($realMime, 'audio/'),
                default => true,
            };

            if (! $matches) {
                throw ValidationException::withMessages([
                    'file' => __("media::media.errors.type_mismatch_{$requiredType}"),
                ]);
            }
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function generateConfiguredVariants(
        string $binary,
        string $sourceMime,
        string $disk,
        string $visibility,
        string $directory,
        string $uuid,
    ): array {
        $presets = (array) config('media.image.variants', []);
        $convertToWebp = (bool) config('media.image.convert_to_webp', false);
        $defaultQuality = (int) config('media.image.default_quality', 84);
        $storage = Storage::disk($disk);
        $generated = [];

        foreach ($presets as $name => $preset) {
            $width = (int) ($preset['width'] ?? 0);
            $height = (int) ($preset['height'] ?? 0);
            $mode = (string) ($preset['mode'] ?? 'contain');
            $quality = (int) ($preset['quality'] ?? $defaultQuality);
            $format = $preset['format'] ?? ($convertToWebp ? 'webp' : null);

            $resized = $this->resizer->resizeBinary(
                binary: $binary,
                sourceMime: $sourceMime,
                targetWidth: $width,
                targetHeight: $height,
                mode: $mode,
                quality: $quality,
                outputFormat: is_string($format) ? $format : null,
            );

            if ($resized === null) {
                continue;
            }

            $variantPath = "{$directory}/variants/{$name}/{$uuid}.{$resized['extension']}";
            $storage->put($variantPath, $resized['binary'], ['visibility' => $visibility]);

            $generated[$name] = [
                'path' => $variantPath,
                'width' => $resized['width'],
                'height' => $resized['height'],
                'size' => $resized['size'],
                'mime_type' => $resized['mime_type'],
                'mode' => $mode,
            ];
        }

        return $generated;
    }

    private function sanitizeOriginalName(string $name): string
    {
        $base = basename(str_replace('\\', '/', $name));
        $cleaned = preg_replace('/[\x00-\x1F\x7F]+/u', '', $base);

        return trim((string) $cleaned) ?: 'file';
    }
}
