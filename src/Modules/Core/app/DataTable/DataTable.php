<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Gamino\Panel\Modules\Core\Validation\RequestValidationSchema;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class DataTable
{
    protected bool $isSimple = false;

    protected bool $showCard = true;

    protected bool $isSearchable = false;

    protected bool $isExportable = true;

    protected bool $isSelectable = true;

    protected bool $isPaginated = true;

    protected bool $isLive = true;

    protected bool $persistInSession = true;

    protected ?int $pollInterval = null;

    protected string $rowActionsStyle = 'buttons';

    protected int $defaultPerPage = 15;

    /** @var array<int, int> */
    protected array $perPageOptions = [10, 15, 25, 50, 100];

    protected ?string $defaultSortBy = 'id';

    protected string $defaultSortDir = 'desc';

    protected string $queryPrefix = '';

    protected string $recordKey = 'id';

    protected ?string $exportTitle = null;

    protected ?string $emptyText = null;

    protected ?string $searchPlaceholder = null;

    public function query(): ?Builder
    {
        return null;
    }

    public function source(): DataSource
    {
        $query = $this->query();
        if ($query !== null) {
            return EloquentSource::make($query);
        }

        throw new RuntimeException(static::class.' must implement either query() or source().');
    }

    /**
     * @return array<int, Column>
     */
    abstract public function columns(): array;

    /**
     * @return array<int, Filter>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * @return array<int, Action>
     */
    public function headerActions(): array
    {
        return [];
    }

    /**
     * @return array<int, Action>
     */
    public function rowActions(): array
    {
        return [];
    }

    /**
     * @return array<int, BulkAction>
     */
    public function bulkActions(): array
    {
        return [];
    }

    public function simple(bool $simple = true): static
    {
        $this->isSimple = $simple;
        if ($simple) {
            $this->showCard = false;
            $this->isSearchable = false;
            $this->isExportable = false;
            $this->isSelectable = false;
            $this->isPaginated = false;
        }

        return $this;
    }

    public function card(bool $show = true): static
    {
        $this->showCard = $show;

        return $this;
    }

    public function searchable(bool $searchable = true): static
    {
        $this->isSearchable = $searchable;

        return $this;
    }

    public function exportable(bool $exportable = true): static
    {
        $this->isExportable = $exportable;

        return $this;
    }

    public function selectable(bool $selectable = true): static
    {
        $this->isSelectable = $selectable;

        return $this;
    }

    public function paginate(bool $paginate = true): static
    {
        $this->isPaginated = $paginate;

        return $this;
    }

    public function live(bool $live = true): static
    {
        $this->isLive = $live;

        return $this;
    }

    public function persistInSession(bool $persist = true): static
    {
        $this->persistInSession = $persist;

        return $this;
    }

    /**
     * Unique, collision-free hash identifying this table instance in session storage.
     */
    public function tableKey(): string
    {
        return md5(static::class.'|'.$this->queryPrefix);
    }

    public function poll(?int $seconds): static
    {
        $this->pollInterval = ($seconds !== null && $seconds > 0) ? $seconds : null;

        return $this;
    }

    public function rowActionsStyle(string $style): static
    {
        $this->rowActionsStyle = strtolower($style) === 'dropdown' ? 'dropdown' : 'buttons';

        return $this;
    }

    public function rowActionsDropdown(bool $dropdown = true): static
    {
        return $this->rowActionsStyle($dropdown ? 'dropdown' : 'buttons');
    }

    public function perPage(int $perPage): static
    {
        $this->defaultPerPage = $perPage;
        if (! in_array($perPage, $this->perPageOptions, true)) {
            $this->perPageOptions[] = $perPage;
            sort($this->perPageOptions);
        }

        return $this;
    }

    public function queryPrefix(string $prefix): static
    {
        $this->queryPrefix = trim($prefix);

        return $this;
    }

    public function exportTitle(string $title): static
    {
        $this->exportTitle = $title;

        return $this;
    }

    public function searchPlaceholder(?string $placeholder): static
    {
        $this->searchPlaceholder = $placeholder;

        return $this;
    }

    public function getRecordKey(mixed $record): string
    {
        if (
            $record instanceof Model
            && method_exists($record, 'encodedId')
            && $this->recordKey === $record->getKeyName()
        ) {
            return (string) $record->encodedId();
        }

        return (string) data_get($record, $this->recordKey, '');
    }

    public function resolveState(?Request $request = null): TableState
    {
        $req = $request ?? request();

        if ($this->persistInSession && $req->hasSession()) {
            $saved = (array) $req->session()->get('datatable_state.'.$this->tableKey(), []);

            return TableState::fromArray(
                saved: $saved,
                defaultPerPage: $this->defaultPerPage,
                allowedPerPage: $this->perPageOptions,
                defaultSortBy: $this->defaultSortBy,
                defaultSortDir: $this->defaultSortDir,
                prefix: $this->queryPrefix,
            );
        }

        return TableState::fromRequest(
            request: $req,
            defaultPerPage: $this->defaultPerPage,
            allowedPerPage: $this->perPageOptions,
            defaultSortBy: $this->defaultSortBy,
            defaultSortDir: $this->defaultSortDir,
            prefix: $this->queryPrefix,
        );
    }

    /**
     * Handle export query parameter (?export=excel|csv|pdf|print&export_scope=current|all).
     */
    public function handleExportIfRequested(?Request $request = null): StreamedResponse|Response|View|null
    {
        $req = $request ?? request();
        $state = $this->resolveState($req);
        $format = $req->query($state->param('export'));

        if (! $this->isExportable || ! is_string($format) || $format === '') {
            return null;
        }

        $scope = strtolower((string) $req->query($state->param('export_scope'), 'current'));
        $columns = $this->columns();
        $filters = $this->filters();
        $source = $this->source();

        if ($scope === 'all') {
            $records = $source->fetchAll($state, $columns, $filters);
        } else {
            $fetched = $source->fetch($state, $columns, $filters, $this->isPaginated);
            $records = $fetched instanceof LengthAwarePaginator
                ? collect($fetched->items())
                : $fetched;
        }

        return app(TableExporter::class)->export(
            format: $format,
            title: $this->exportTitle ?? class_basename(static::class),
            columns: $columns,
            records: $records,
        );
    }

    /**
     * Resolve all data and configuration needed to render <x-core::datatable.view />.
     *
     * @return array<string, mixed>
     */
    public function resolve(?Request $request = null): array
    {
        $req = $request ?? request();
        $state = $this->resolveState($req);
        $columns = $this->columns();
        $filters = $this->filters();
        $rawFilterValues = $state->filters;
        [$state, $filterErrors] = $this->validateFilters($state, $filters);
        $user = $req->user();

        $fetched = $this->source()->fetch($state, $columns, $filters, $this->isPaginated);
        $paginator = $fetched instanceof LengthAwarePaginator ? $fetched : null;
        $records = $paginator !== null ? collect($paginator->items()) : $fetched;

        $headerActions = array_values(array_filter(
            $this->headerActions(),
            static fn (Action $action): bool => $action->isAllowedFor($user),
        ));

        $bulkActions = array_values(array_filter(
            $this->bulkActions(),
            static fn (BulkAction $action): bool => $action->isAllowedFor($user),
        ));

        $searchableLabels = array_values(array_map(
            static fn (Column $c): string => $c->label,
            array_filter($columns, static fn (Column $c): bool => $c->isSearchable),
        ));
        $hasSearchableColumns = $searchableLabels !== [];
        $resolvedSearchPlaceholder = $this->searchPlaceholder
            ?? ($searchableLabels !== []
                ? __('core::datatable.search_by_placeholder', ['fields' => implode('، ', $searchableLabels)])
                : __('core::datatable.search_placeholder'));

        return [
            'table' => $this,
            'tableKey' => $this->tableKey(),
            'persistInSession' => $this->persistInSession,
            'state' => $state,
            'columns' => $columns,
            'filters' => $this->isSimple ? [] : $filters,
            'rawFilterValues' => $rawFilterValues,
            'filterErrors' => $filterErrors,
            'filterValidationSchema' => $this->isSimple ? null : $this->buildFilterValidationSchema($state, $filters),
            'records' => $records,
            'paginator' => $paginator,
            'headerActions' => $this->isSimple ? [] : $headerActions,
            'rowActions' => $this->rowActions(),
            'bulkActions' => ($this->isSelectable && ! $this->isSimple) ? $bulkActions : [],
            'user' => $user,
            'isSimple' => $this->isSimple,
            'showCard' => $this->showCard,
            'isSearchable' => $this->isSearchable && $hasSearchableColumns,
            'searchPlaceholder' => $resolvedSearchPlaceholder,
            'isExportable' => $this->isExportable && ! $this->isSimple,
            'isSelectable' => $this->isSelectable && ! $this->isSimple && $bulkActions !== [],
            'isPaginated' => $this->isPaginated && $paginator !== null,
            'isLive' => $this->isLive,
            'pollInterval' => $this->pollInterval,
            'rowActionsStyle' => $this->rowActionsStyle,
            'perPageOptions' => $this->perPageOptions,
            'emptyText' => $this->emptyText ?? __('core::datatable.empty'),
        ];
    }

    /**
     * Validate submitted filter values server-side against each Filter's rules().
     *
     * @param  array<int, Filter>  $filters
     * @return array{0: TableState, 1: array<string, string>}
     */
    private function validateFilters(TableState $state, array $filters): array
    {
        if ($state->filters === [] || $filters === []) {
            return [$state, []];
        }

        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($filters as $filter) {
            if ($filter->rules === [] || ! array_key_exists($filter->key, $state->filters)) {
                continue;
            }

            $rules[$filter->key] = ['nullable', ...$filter->rules];
            $attributes[$filter->key] = $filter->label;

            foreach ($filter->messages as $ruleName => $msg) {
                $messages["{$filter->key}.{$ruleName}"] = $msg;
            }
        }

        if ($rules === []) {
            return [$state, []];
        }

        $validator = Validator::make($state->filters, $rules, $messages, $attributes);

        if (! $validator->fails()) {
            return [$state, []];
        }

        $errors = [];
        $cleanFilters = $state->filters;

        foreach ($validator->errors()->messages() as $key => $fieldErrors) {
            $errors[$key] = (string) ($fieldErrors[0] ?? '');
            unset($cleanFilters[$key]);
        }

        $cleanState = new TableState(
            search: $state->search,
            filters: $cleanFilters,
            sortBy: $state->sortBy,
            sortDir: $state->sortDir,
            page: $state->page,
            perPage: $state->perPage,
            prefix: $state->prefix,
        );

        return [$cleanState, $errors];
    }

    /**
     * Build a client-side RequestValidationSchema JSON payload for filters with rules().
     *
     * @param  array<int, Filter>  $filters
     */
    private function buildFilterValidationSchema(TableState $state, array $filters): ?string
    {
        $rawRules = [];
        $customMessages = [];
        $customAttributes = [];

        foreach ($filters as $filter) {
            if ($filter->rules === []) {
                continue;
            }

            $fieldName = $this->persistInSession
                ? "filters[{$filter->key}]"
                : $state->param('filters').'['.$filter->key.']';
            $rawRules[$fieldName] = $filter->rules;
            $customAttributes[$fieldName] = $filter->label;

            foreach ($filter->messages as $ruleName => $msg) {
                $customMessages["{$fieldName}.{$ruleName}"] = $msg;
            }
        }

        if ($rawRules === []) {
            return null;
        }

        $schema = app(RequestValidationSchema::class)->buildFromRules(
            rawRules: $rawRules,
            customMessages: $customMessages,
            customAttributes: $customAttributes,
            options: ['precognition' => false, 'showValid' => false, 'validateOn' => 'submit'],
        );

        return json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: null;
    }
}
