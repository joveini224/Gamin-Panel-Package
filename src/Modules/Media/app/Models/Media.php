<?php

namespace Gamino\Panel\Modules\Media\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Support\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class Media extends BaseModel
{
    use SoftDeletes;

    protected $table = 'media';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'folder_id',
        'uploaded_by',
        'disk',
        'visibility',
        'directory',
        'file_name',
        'original_name',
        'mime_type',
        'extension',
        'size',
        'checksum',
        'alt',
        'meta',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'meta' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $media): void {
            if (blank($media->uuid)) {
                $media->uuid = (string) Str::uuid();
            }
        });
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(Panel::userModel(), 'uploaded_by');
    }

    public function path(?string $variant = null): string
    {
        if ($variant !== null) {
            $variantPath = data_get($this->meta, "variants.{$variant}.path");

            if (is_string($variantPath) && $variantPath !== '') {
                return $variantPath;
            }
        }

        return trim($this->directory, '/').'/'.$this->file_name;
    }

    public function hasVariant(string $variant): bool
    {
        return filled(data_get($this->meta, "variants.{$variant}.path"));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function variants(): array
    {
        $variants = data_get($this->meta, 'variants', []);

        return is_array($variants) ? $variants : [];
    }

    public function isImage(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }

    public function isPublic(): bool
    {
        return $this->visibility === 'public';
    }

    public function isPrivate(): bool
    {
        return $this->visibility !== 'public';
    }

    public function humanSize(): string
    {
        $bytes = (int) $this->size;

        if ($bytes < 1024) {
            return $bytes.' B';
        }

        $kb = $bytes / 1024;

        if ($kb < 1024) {
            return number_format($kb, 1).' KB';
        }

        return number_format($kb / 1024, 2).' MB';
    }

    /**
     * Smart URL: direct/CDN URL for public media, expiring signed URL for private media.
     */
    public function url(?string $variant = null, ?int $expirationMinutes = null): string
    {
        if ($this->isPrivate()) {
            return $this->temporaryUrl($expirationMinutes, $variant);
        }

        return $this->publicUrl($variant);
    }

    /**
     * Direct public or CDN URL (best for public assets & CKEditor content).
     */
    public function publicUrl(?string $variant = null): string
    {
        $relativePath = ltrim($this->path($variant), '/');
        $cdnUrl = config('media.cdn_url');

        if (is_string($cdnUrl) && $cdnUrl !== '') {
            return rtrim($cdnUrl, '/').'/'.$relativePath;
        }

        if ($this->disk === 'public') {
            return asset('storage/'.$relativePath);
        }

        $disk = Storage::disk($this->disk);

        if (method_exists($disk, 'url')) {
            return $disk->url($relativePath);
        }

        return $this->indirectUrl($variant);
    }

    /**
     * Indirect proxy URL hiding real disk, server, and physical path.
     */
    public function indirectUrl(?string $variant = null, bool $download = false): string
    {
        if ($download) {
            return route('media.download', array_filter([
                'uuid' => $this->uuid,
                'variant' => $variant,
            ]));
        }

        return route('media.show', array_filter([
            'uuid' => $this->uuid,
            'variant' => $variant,
        ]));
    }

    /**
     * Time-limited expiring URL (native S3/MinIO temporaryUrl when available, otherwise Laravel signed route).
     */
    public function temporaryUrl(?int $minutes = null, ?string $variant = null, bool $download = false): string
    {
        $ttl = $minutes ?? (int) config('media.temporary_url_minutes', 15);
        $expiresAt = now()->addMinutes($ttl);
        $disk = Storage::disk($this->disk);

        if (! $download && method_exists($disk, 'providesTemporaryUrls') && $disk->providesTemporaryUrls()) {
            return $disk->temporaryUrl($this->path($variant), $expiresAt);
        }

        return URL::temporarySignedRoute('media.signed', $expiresAt, array_filter([
            'uuid' => $this->uuid,
            'variant' => $variant,
            'download' => $download ? 1 : null,
        ]));
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('original_name', 'like', "%{$term}%")
                ->orWhere('alt', 'like', "%{$term}%")
                ->orWhere('extension', 'like', "%{$term}%");
        });
    }

    public function scopeOfType(Builder $query, ?string $type): Builder
    {
        return match ($type) {
            'image' => $query->where('mime_type', 'like', 'image/%'),
            'video' => $query->where('mime_type', 'like', 'video/%'),
            'audio' => $query->where('mime_type', 'like', 'audio/%'),
            'document' => $query->where('mime_type', 'not like', 'image/%')
                ->where('mime_type', 'not like', 'video/%')
                ->where('mime_type', 'not like', 'audio/%'),
            default => $query,
        };
    }
}
