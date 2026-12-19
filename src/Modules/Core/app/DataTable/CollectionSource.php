<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class CollectionSource implements DataSource
{
    /** @var Collection<int, mixed> */
    private readonly Collection $items;

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public function __construct(Collection|array $items)
    {
        $this->items = $items instanceof Collection ? $items : collect($items);
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function make(Collection|array $items): self
    {
        return new self($items);
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return LengthAwarePaginator<int, mixed>|Collection<int, mixed>
     */
    public function fetch(TableState $state, array $columns, array $filters, bool $paginate = true): LengthAwarePaginator|Collection
    {
        $filtered = $this->applyPipeline($this->items, $state, $columns, $filters);

        if (! $paginate) {
            return $filtered->values();
        }

        $total = $filtered->count();
        $slice = $filtered->forPage($state->page, $state->perPage)->values();

        return new LengthAwarePaginator(
            items: $slice,
            total: $total,
            perPage: $state->perPage,
            currentPage: $state->page,
            options: [
                'path' => request()->url(),
                'pageName' => $state->param('page'),
                'query' => request()->query(),
            ],
        );
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return Collection<int, mixed>
     */
    public function fetchAll(TableState $state, array $columns, array $filters): Collection
    {
        return $this->applyPipeline($this->items, $state, $columns, $filters)->values();
    }

    /**
     * @param  Collection<int, mixed>  $items
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return Collection<int, mixed>
     */
    private function applyPipeline(Collection $items, TableState $state, array $columns, array $filters): Collection
    {
        $result = $items;

        if ($state->search !== '') {
            $searchableColumns = array_values(array_filter(
                $columns,
                static fn (Column $col): bool => $col->isSearchable,
            ));

            if ($searchableColumns !== []) {
                $needle = mb_strtolower($state->search);
                $result = $result->filter(static function (mixed $record) use ($searchableColumns, $needle): bool {
                    foreach ($searchableColumns as $col) {
                        $val = mb_strtolower((string) $col->resolvePlainValue($record));
                        if (str_contains($val, $needle)) {
                            return true;
                        }
                    }

                    return false;
                });
            }
        }

        foreach ($filters as $filter) {
            $value = $state->filters[$filter->key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            if ($filter->collectionCallback !== null) {
                $result = $result->filter(static fn (mixed $record): bool => (bool) ($filter->collectionCallback)($record, $value));
            } elseif ($filter->type === 'text') {
                $colKey = $filter->column ?? $filter->key;
                $needle = mb_strtolower(trim((string) $value));
                $result = $result->filter(static fn (mixed $record): bool => str_contains(mb_strtolower((string) data_get($record, $colKey)), $needle));
            } else {
                $colKey = $filter->column ?? $filter->key;
                $result = $result->filter(static fn (mixed $record): bool => (string) data_get($record, $colKey) === (string) $value);
            }
        }

        if ($state->sortBy !== null) {
            foreach ($columns as $col) {
                $target = $col->resolveSortTarget($state->sortBy);
                if ($target !== null) {
                    $sortKey = $target['column'];
                    $result = $state->sortDir === 'desc'
                        ? $result->sortByDesc(static fn (mixed $record): mixed => data_get($record, $sortKey))
                        : $result->sortBy(static fn (mixed $record): mixed => data_get($record, $sortKey));
                    break;
                }
            }
        }

        return $result;
    }
}
