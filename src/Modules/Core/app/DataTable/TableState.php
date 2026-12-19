<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Http\Request;

class TableState
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function __construct(
        public readonly string $search = '',
        public readonly array $filters = [],
        public readonly ?string $sortBy = null,
        public readonly string $sortDir = 'desc',
        public readonly int $page = 1,
        public readonly int $perPage = 15,
        public readonly string $prefix = '',
    ) {}

    /**
     * @param  array<int, int>  $allowedPerPage
     */
    public static function fromRequest(
        Request $request,
        int $defaultPerPage = 15,
        array $allowedPerPage = [10, 15, 25, 50, 100],
        ?string $defaultSortBy = null,
        string $defaultSortDir = 'desc',
        string $prefix = '',
    ): self {
        $key = static fn (string $name): string => $prefix !== '' ? "{$prefix}_{$name}" : $name;

        $search = trim((string) $request->query($key('search'), ''));
        $rawFilters = $request->query($key('filters'), []);
        $filters = is_array($rawFilters)
            ? array_filter($rawFilters, static fn (mixed $v): bool => $v !== null && $v !== '')
            : [];

        $sortParam = $key('sort');
        $sortBy = $request->query->has($sortParam) ? $request->query($sortParam) : $defaultSortBy;
        $sortBy = is_string($sortBy) && trim($sortBy) !== '' && trim($sortBy) !== 'none' ? trim($sortBy) : null;

        $rawDir = strtolower((string) $request->query($key('dir'), $defaultSortDir));
        $sortDir = in_array($rawDir, ['asc', 'desc'], true) ? $rawDir : 'desc';

        $page = max(1, (int) $request->query($key('page'), 1));

        $requestedPerPage = (int) $request->query($key('per_page'), $defaultPerPage);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : $defaultPerPage;

        return new self(
            search: $search,
            filters: $filters,
            sortBy: $sortBy,
            sortDir: $sortDir,
            page: $page,
            perPage: $perPage,
            prefix: $prefix,
        );
    }

    /**
     * Hydrate TableState from a saved session array (for clean, GET-free URLs).
     *
     * @param  array<string, mixed>  $saved
     * @param  array<int, int>  $allowedPerPage
     */
    public static function fromArray(
        array $saved,
        int $defaultPerPage = 15,
        array $allowedPerPage = [10, 15, 25, 50, 100],
        ?string $defaultSortBy = null,
        string $defaultSortDir = 'desc',
        string $prefix = '',
    ): self {
        $search = trim((string) ($saved['search'] ?? ''));
        $rawFilters = $saved['filters'] ?? [];
        $filters = is_array($rawFilters)
            ? array_filter($rawFilters, static fn (mixed $v): bool => $v !== null && $v !== '')
            : [];

        $sortBy = array_key_exists('sort', $saved) ? $saved['sort'] : $defaultSortBy;
        $sortBy = is_string($sortBy) && trim($sortBy) !== '' && trim($sortBy) !== 'none' ? trim($sortBy) : null;

        $rawDir = strtolower((string) ($saved['dir'] ?? $defaultSortDir));
        $sortDir = in_array($rawDir, ['asc', 'desc'], true) ? $rawDir : 'desc';

        $page = max(1, (int) ($saved['page'] ?? 1));

        $requestedPerPage = (int) ($saved['per_page'] ?? $defaultPerPage);
        $perPage = in_array($requestedPerPage, $allowedPerPage, true) ? $requestedPerPage : $defaultPerPage;

        return new self(
            search: $search,
            filters: $filters,
            sortBy: $sortBy,
            sortDir: $sortDir,
            page: $page,
            perPage: $perPage,
            prefix: $prefix,
        );
    }

    public function param(string $name): string
    {
        return $this->prefix !== '' ? "{$this->prefix}_{$name}" : $name;
    }
}
