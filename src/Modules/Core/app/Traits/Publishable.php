<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Gamino\Panel\Modules\Core\Enums\PublishStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Adds standard draft/published/scheduled/archived publishing lifecycle to models.
 *
 * Expected columns: `status` (string) and optional `published_at` (timestamp nullable).
 */
trait Publishable
{
    public function initializePublishable(): void
    {
        if (! array_key_exists('status', $this->casts)) {
            $this->casts['status'] = PublishStatus::class;
        }

        if (! array_key_exists('published_at', $this->casts)) {
            $this->casts['published_at'] = 'datetime';
        }
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q): void {
                $q->where('status', PublishStatus::Published->value)
                    ->orWhere(function (Builder $sub): void {
                        $sub->where('status', PublishStatus::Scheduled->value)
                            ->whereNotNull('published_at')
                            ->where('published_at', '<=', now());
                    });
            })
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PublishStatus::Draft->value);
    }

    public function isPublished(): bool
    {
        $status = $this->status instanceof PublishStatus
            ? $this->status
            : PublishStatus::tryFrom((string) $this->status);

        if ($status === PublishStatus::Published) {
            return $this->published_at === null || $this->published_at->isPast();
        }

        if ($status === PublishStatus::Scheduled) {
            return $this->published_at !== null && $this->published_at->isPast();
        }

        return false;
    }

    public function publish(?Carbon $at = null): bool
    {
        $publishAt = $at ?? $this->published_at ?? now();
        $status = $publishAt->isFuture() ? PublishStatus::Scheduled : PublishStatus::Published;

        return $this->update([
            'status' => $status,
            'published_at' => $publishAt,
        ]);
    }

    public function unpublish(): bool
    {
        return $this->update([
            'status' => PublishStatus::Draft,
        ]);
    }
}
