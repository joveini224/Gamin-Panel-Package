<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Adds automatic ordering and batch reordering via a `sort_order` integer column.
 */
trait Sortable
{
    public static function bootSortable(): void
    {
        static::creating(static function (Model $model): void {
            /** @var self&Model $model */
            $column = $model->sortOrderColumn();
            if ($model->getAttribute($column) === null) {
                $max = static::query()->max($column);
                $model->setAttribute($column, is_numeric($max) ? ((int) $max + 1) : 1);
            }
        });
    }

    public function sortOrderColumn(): string
    {
        return property_exists($this, 'sortOrderColumn') ? (string) $this->sortOrderColumn : 'sort_order';
    }

    public function scopeOrdered(Builder $query, string $direction = 'asc'): Builder
    {
        $dir = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return $query->orderBy($this->sortOrderColumn(), $dir)->orderBy($this->getKeyName(), $dir);
    }

    /**
     * Reorder records according to an ordered list of primary keys.
     *
     * @param  array<int, int|string>  $orderedIds
     */
    public static function reorderByIds(array $orderedIds): void
    {
        $instance = new static;
        $column = $instance->sortOrderColumn();
        $keyName = $instance->getKeyName();

        foreach (array_values($orderedIds) as $index => $id) {
            static::query()
                ->where($keyName, $id)
                ->update([$column => $index + 1]);
        }
    }
}
