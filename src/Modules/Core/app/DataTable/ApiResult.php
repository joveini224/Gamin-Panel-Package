<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Support\Collection;

class ApiResult
{
    /** @var Collection<int, mixed> */
    public readonly Collection $items;

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public function __construct(
        Collection|array $items,
        public readonly int $total,
        public readonly int $page = 1,
        public readonly int $perPage = 15,
    ) {
        $this->items = $items instanceof Collection ? $items : collect($items);
    }

    /**
     * @param  Collection<int, mixed>|array<int, mixed>  $items
     */
    public static function make(Collection|array $items, int $total, int $page = 1, int $perPage = 15): self
    {
        return new self($items, $total, $page, $perPage);
    }
}
