<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class EloquentSource implements DataSource
{
    public function __construct(
        private readonly Builder $query,
    ) {}

    public static function make(Builder $query): self
    {
        return new self($query);
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return LengthAwarePaginator<int, mixed>|Collection<int, mixed>
     */
    public function fetch(TableState $state, array $columns, array $filters, bool $paginate = true): LengthAwarePaginator|Collection
    {
        $builder = $this->applyPipeline(clone $this->query, $state, $columns, $filters);

        if (! $paginate) {
            return $builder->get();
        }

        return $builder
            ->paginate($state->perPage, ['*'], $state->param('page'), $state->page)
            ->withQueryString();
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return Collection<int, mixed>
     */
    public function fetchAll(TableState $state, array $columns, array $filters): Collection
    {
        return $this->applyPipeline(clone $this->query, $state, $columns, $filters)->get();
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     */
    private function applyPipeline(Builder $builder, TableState $state, array $columns, array $filters): Builder
    {
        if ($state->search !== '') {
            $searchableColumns = array_values(array_filter(
                $columns,
                static fn (Column $col): bool => $col->isSearchable,
            ));

            if ($searchableColumns !== []) {
                $term = $state->search;
                $builder->where(function (Builder $q) use ($searchableColumns, $term): void {
                    foreach ($searchableColumns as $col) {
                        if ($col->searchCallback !== null) {
                            ($col->searchCallback)($q, $term);
                        } else {
                            $columnKey = $col->searchColumn ?? $col->key;
                            $q->orWhere($columnKey, 'like', "%{$term}%");
                        }
                    }
                });
            }
        }

        foreach ($filters as $filter) {
            $value = $state->filters[$filter->key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            if ($filter->queryCallback !== null) {
                ($filter->queryCallback)($builder, $value);
            } elseif ($filter->type === 'text') {
                $builder->where($filter->column ?? $filter->key, 'like', '%'.trim((string) $value).'%');
            } elseif ($filter->type === 'date') {
                $builder->whereDate($filter->column ?? $filter->key, (string) $value);
            } else {
                $builder->where($filter->column ?? $filter->key, $value);
            }
        }

        if ($state->sortBy !== null) {
            foreach ($columns as $col) {
                $target = $col->resolveSortTarget($state->sortBy);
                if ($target !== null) {
                    if ($target['callback'] !== null) {
                        ($target['callback'])($builder, $state->sortDir);
                    } else {
                        $builder->orderBy($target['column'], $state->sortDir);
                    }
                    break;
                }
            }
        }

        return $builder;
    }
}
