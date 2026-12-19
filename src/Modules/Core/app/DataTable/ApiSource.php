<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ApiSource implements DataSource
{
    /**
     * @param  Closure(TableState): ApiResult  $fetcher
     * @param  (Closure(TableState): Collection<int, mixed>|array<int, mixed>)|null  $allFetcher
     */
    public function __construct(
        private readonly Closure $fetcher,
        private readonly ?Closure $allFetcher = null,
    ) {}

    /**
     * @param  Closure(TableState): ApiResult  $fetcher
     * @param  (Closure(TableState): Collection<int, mixed>|array<int, mixed>)|null  $allFetcher
     */
    public static function make(Closure $fetcher, ?Closure $allFetcher = null): self
    {
        return new self($fetcher, $allFetcher);
    }

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return LengthAwarePaginator<int, mixed>|Collection<int, mixed>
     */
    public function fetch(TableState $state, array $columns, array $filters, bool $paginate = true): LengthAwarePaginator|Collection
    {
        $result = ($this->fetcher)($state);

        if (! $paginate) {
            return $result->items->values();
        }

        return new LengthAwarePaginator(
            items: $result->items->values(),
            total: $result->total,
            perPage: max(1, $result->perPage),
            currentPage: max(1, $result->page),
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
        if ($this->allFetcher !== null) {
            $all = ($this->allFetcher)($state);

            return $all instanceof Collection ? $all->values() : collect($all)->values();
        }

        $wideState = new TableState(
            search: $state->search,
            filters: $state->filters,
            sortBy: $state->sortBy,
            sortDir: $state->sortDir,
            page: 1,
            perPage: 1000,
            prefix: $state->prefix,
        );

        return ($this->fetcher)($wideState)->items->values();
    }
}
