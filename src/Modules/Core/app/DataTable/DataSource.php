<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface DataSource
{
    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return LengthAwarePaginator<int, mixed>|Collection<int, mixed>
     */
    public function fetch(TableState $state, array $columns, array $filters, bool $paginate = true): LengthAwarePaginator|Collection;

    /**
     * @param  array<int, Column>  $columns
     * @param  array<int, Filter>  $filters
     * @return Collection<int, mixed>
     */
    public function fetchAll(TableState $state, array $columns, array $filters): Collection;
}
