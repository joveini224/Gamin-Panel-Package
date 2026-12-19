<?php

namespace Gamino\Panel\Modules\Media\Traits;

use Gamino\Panel\Modules\Media\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasMedia
{
    public function media(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable', 'mediables')
            ->withPivot(['collection', 'order_column'])
            ->withTimestamps()
            ->orderBy('mediables.order_column');
    }

    /**
     * @return Collection<int, Media>
     */
    public function getMedia(string $collection = 'default'): Collection
    {
        return $this->media()
            ->wherePivot('collection', $collection)
            ->get();
    }

    public function getFirstMedia(string $collection = 'default'): ?Media
    {
        return $this->media()
            ->wherePivot('collection', $collection)
            ->first();
    }

    public function getFirstMediaId(string $collection = 'default'): ?int
    {
        return $this->getFirstMedia($collection)?->getKey();
    }

    public function getFirstMediaUrl(string $collection = 'default', ?string $variant = null, ?string $fallback = null): ?string
    {
        $media = $this->getFirstMedia($collection);

        return $media ? $media->url($variant) : $fallback;
    }

    public function hasMedia(string $collection = 'default'): bool
    {
        return $this->media()
            ->wherePivot('collection', $collection)
            ->exists();
    }

    /**
     * Attach one or more media items to a named collection without detaching existing items.
     *
     * @param  int|Media|array<int, int|Media>  $media
     */
    public function attachMedia(int|Media|array $media, string $collection = 'default'): void
    {
        $ids = $this->normalizeMediaIds($media);
        $nextOrder = (int) $this->media()->wherePivot('collection', $collection)->max('mediables.order_column');

        foreach ($ids as $id) {
            $nextOrder++;
            $this->media()->syncWithoutDetaching([
                $id => [
                    'collection' => $collection,
                    'order_column' => $nextOrder,
                ],
            ]);
        }
    }

    /**
     * Replace all media in a specific collection (leaving other collections untouched).
     *
     * @param  int|Media|array<int, int|Media>|null  $media
     */
    public function syncMedia(int|Media|array|null $media, string $collection = 'default'): void
    {
        $this->detachMedia(null, $collection);

        if ($media === null) {
            return;
        }

        $ids = $this->normalizeMediaIds($media);

        foreach ($ids as $index => $id) {
            $this->media()->attach($id, [
                'collection' => $collection,
                'order_column' => $index + 1,
            ]);
        }
    }

    /**
     * Detach specific media or all media from a collection.
     *
     * @param  int|Media|array<int, int|Media>|null  $media
     */
    public function detachMedia(int|Media|array|null $media = null, string $collection = 'default'): void
    {
        $query = $this->media()->wherePivot('collection', $collection);

        if ($media === null) {
            $query->detach();

            return;
        }

        $query->detach($this->normalizeMediaIds($media));
    }

    /**
     * @param  int|Media|array<int, int|Media>  $media
     * @return array<int, int>
     */
    private function normalizeMediaIds(int|Media|array $media): array
    {
        $items = is_array($media) ? $media : [$media];

        return collect($items)
            ->filter(fn (mixed $item): bool => $item instanceof Media || (is_numeric($item) && (int) $item > 0))
            ->map(fn (int|Media $item): int => $item instanceof Media ? (int) $item->getKey() : (int) $item)
            ->unique()
            ->values()
            ->all();
    }
}
