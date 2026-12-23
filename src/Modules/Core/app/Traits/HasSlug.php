<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Generates and enforces unique URL slugs with full Persian/Unicode + Latin support.
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::creating(static function (Model $model): void {
            /** @var self&Model $model */
            $column = $model->slugColumn();
            $current = (string) ($model->getAttribute($column) ?? '');

            if (trim($current) === '') {
                $source = $model->resolveSlugSourceValue();
                $current = static::slugify($source);
            } else {
                $current = static::slugify($current);
            }

            if ($current === '') {
                $current = 'item-'.strtolower(substr(bin2hex(random_bytes(4)), 0, 8));
            }

            $model->setAttribute($column, $model->makeUniqueSlug($current));
        });

        static::updating(static function (Model $model): void {
            /** @var self&Model $model */
            $column = $model->slugColumn();
            if (! $model->isDirty($column)) {
                return;
            }

            $current = static::slugify((string) ($model->getAttribute($column) ?? ''));
            if ($current === '') {
                $current = static::slugify($model->resolveSlugSourceValue());
            }

            if ($current !== '') {
                $model->setAttribute($column, $model->makeUniqueSlug($current, $model->getKey()));
            }
        });
    }

    public function slugColumn(): string
    {
        return property_exists($this, 'slugColumn') ? (string) $this->slugColumn : 'slug';
    }

    public function slugSourceColumn(): string
    {
        return property_exists($this, 'slugSource') ? (string) $this->slugSource : 'title';
    }

    protected function resolveSlugSourceValue(): string
    {
        $sourceColumn = $this->slugSourceColumn();

        if (method_exists($this, 'isTranslatableAttribute') && $this->isTranslatableAttribute($sourceColumn)) {
            $translations = $this->getTranslations($sourceColumn);
            // Prefer English slug if present, then default locale, then first non-empty
            if (! empty($translations['en'])) {
                return (string) $translations['en'];
            }
            $default = (string) config('locales.default', 'fa');
            if (! empty($translations[$default])) {
                return (string) $translations[$default];
            }
            foreach ($translations as $val) {
                if (is_string($val) && trim($val) !== '') {
                    return $val;
                }
            }

            return '';
        }

        return (string) ($this->getAttribute($sourceColumn) ?? '');
    }

    public static function slugify(string $value): string
    {
        $value = mb_strtolower(trim($value), 'UTF-8');
        // Replace Arabic/Persian half-space (ZWNJ) and punctuation with hyphen
        $value = preg_replace('/[\x{200C}\s_]+/u', '-', $value) ?? $value;
        // Keep Unicode letters, numbers, and hyphens
        $value = preg_replace('/[^\p{L}\p{N}-]+/u', '', $value) ?? $value;
        $value = preg_replace('/-+/u', '-', $value) ?? $value;

        return trim($value, '-');
    }

    protected function makeUniqueSlug(string $baseSlug, mixed $ignoreId = null): string
    {
        $column = $this->slugColumn();
        $slug = $baseSlug;
        $counter = 2;

        while ($this->slugExists($slug, $ignoreId, $column)) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    protected function slugExists(string $slug, mixed $ignoreId, string $column): bool
    {
        $query = static::query()->where($column, $slug);

        if ($ignoreId !== null) {
            $query->where($this->getKeyName(), '!=', $ignoreId);
        }

        return $query->exists();
    }

    public function scopeWhereSlug(Builder $query, string $slug): Builder
    {
        return $query->where($this->slugColumn(), $slug);
    }
}
