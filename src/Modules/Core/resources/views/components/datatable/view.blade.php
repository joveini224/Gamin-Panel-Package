@props([
    'table',
])

@php
    $data = $table->resolve(request());
    $tableKey = $data['tableKey'];
    $persistInSession = (bool) ($data['persistInSession'] ?? true);
    $stateEndpoint = \Illuminate\Support\Facades\Route::has('core.datatable.state') ? route('core.datatable.state') : '';
    /** @var \Gamino\Panel\Modules\Core\DataTable\TableState $state */
    $state = $data['state'];
    /** @var array<int, \Gamino\Panel\Modules\Core\DataTable\Column> $columns */
    $columns = $data['columns'];
    /** @var array<int, \Gamino\Panel\Modules\Core\DataTable\Filter> $filters */
    $filters = $data['filters'];
    $rawFilterValues = $data['rawFilterValues'] ?? [];
    $filterErrors = $data['filterErrors'] ?? [];
    $filterValidationSchema = $data['filterValidationSchema'] ?? null;
    $records = $data['records'];
    $paginator = $data['paginator'];
    $headerActions = $data['headerActions'];
    $rowActions = $data['rowActions'];
    $bulkActions = $data['bulkActions'];
    $user = $data['user'];
    $isSimple = $data['isSimple'];
    $showCard = $data['showCard'];
    $isSearchable = $data['isSearchable'];
    $searchPlaceholder = $data['searchPlaceholder'];
    $isExportable = $data['isExportable'];
    $isSelectable = $data['isSelectable'];
    $isPaginated = $data['isPaginated'];
    $isLive = $data['isLive'];
    $pollInterval = $data['pollInterval'];
    $rowActionsStyle = $data['rowActionsStyle'];
    $perPageOptions = $data['perPageOptions'];
    $emptyText = $data['emptyText'];

    $hasRowActions = count($rowActions) > 0;
    $hasActiveFilters = $state->search !== '' || $state->filters !== [];
    $tableUid = 'dt_'.substr(md5(get_class($table).$state->prefix), 0, 8);
    $filterBoxId = $tableUid.'_filters';

    $buildUrl = static function (array $overrides = []) use ($state): string {
        $query = request()->query();
        foreach ($overrides as $k => $v) {
            if ($v === null || $v === '' || $v === []) {
                unset($query[$k]);
            } else {
                $query[$k] = $v;
            }
        }
        return request()->url().($query !== [] ? '?'.http_build_query($query) : '');
    };

    $resetUrl = $buildUrl([
        $state->param('search') => null,
        $state->param('filters') => null,
        $state->param('page') => null,
    ]);

    $activeFilterChips = [];
    $activeBoxFilterCount = 0;

    if ($state->search !== '') {
        $activeBoxFilterCount++;
        $activeFilterChips[] = [
            'action' => 'remove_search',
            'filter_key' => '',
            'label' => __('core::datatable.search'),
            'value' => $state->search,
            'remove_url' => $buildUrl([
                $state->param('search') => null,
                $state->param('page') => null,
            ]),
        ];
    }

    foreach ($filters as $filter) {
        $val = $state->filters[$filter->key] ?? null;
        if ($val === null || $val === '') {
            continue;
        }
        $activeBoxFilterCount++;
        $remainingFilters = $state->filters;
        unset($remainingFilters[$filter->key]);
        $displayVal = $filter->type === 'select'
            ? ($filter->options[$val] ?? (string) $val)
            : (string) $val;

        $activeFilterChips[] = [
            'action' => 'remove_filter',
            'filter_key' => $filter->key,
            'label' => $filter->label,
            'value' => $displayVal,
            'remove_url' => $buildUrl([
                $state->param('filters') => $remainingFilters !== [] ? $remainingFilters : null,
                $state->param('page') => null,
            ]),
        ];
    }
@endphp

<div
    @class(['card' => $showCard, 'gamino-dt-root'])
    data-datatable-root="{{ $tableUid }}"
    data-dt-table-key="{{ $tableKey }}"
    data-dt-session="{{ $persistInSession ? 'true' : 'false' }}"
    data-dt-state-url="{{ $stateEndpoint }}"
    data-dt-live="{{ $isLive ? 'true' : 'false' }}"
    data-dt-poll="{{ $pollInterval ?? 0 }}"
    data-confirm-title="{{ __('core::datatable.confirm_title') }}"
    data-confirm-yes="{{ __('core::datatable.confirm_yes') }}"
    data-confirm-cancel="{{ __('core::datatable.confirm_cancel') }}"
    data-selected-template="{{ __('core::datatable.selected_count', ['count' => ':count']) }}"
>
    @if ($isSearchable || count($filters) > 0 || count($headerActions) > 0 || $isExportable || ($isPaginated && ! $isSimple))
        <div @class(['card-header bg-transparent border-0 pb-0 pt-3' => $showCard, 'mb-2' => ! $showCard])>
            <form
                method="{{ $persistInSession ? 'POST' : 'GET' }}"
                action="{{ $persistInSession ? $stateEndpoint : request()->url() }}"
                data-dt-filter-form
                @if ($filterValidationSchema)
                    novalidate
                    data-validate-request="true"
                    data-validate-schema="{{ $filterValidationSchema }}"
                @endif
            >
                @if ($persistInSession)
                    @csrf
                    <input type="hidden" name="table_key" value="{{ $tableKey }}" />
                    <input type="hidden" name="action" value="apply" />
                @else
                    @foreach (request()->except([$state->param('search'), $state->param('filters'), $state->param('page'), $state->param('per_page')]) as $qKey => $qVal)
                        @if (is_scalar($qVal))
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}" />
                        @endif
                    @endforeach
                @endif

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <!-- Filter Toggle & Per-Page -->
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1">
                        @if ($isSearchable || count($filters) > 0)
                            <button
                                type="button"
                                class="btn btn-sm {{ $activeBoxFilterCount > 0 ? 'btn-outline-primary' : 'btn-light-subtle-border' }} d-inline-flex align-items-center gap-1"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $filterBoxId }}"
                                aria-expanded="false"
                                aria-controls="{{ $filterBoxId }}"
                            >
                                <i class="bi bi-funnel"></i>
                                <span>{{ __('core::datatable.filters') }}</span>
                                @if ($activeBoxFilterCount > 0)
                                    <span class="badge bg-primary rounded-pill">{{ $activeBoxFilterCount }}</span>
                                @endif
                            </button>
                        @endif

                        @if ($isPaginated && ! $isSimple)
                            <select name="{{ $persistInSession ? 'per_page' : $state->param('per_page') }}" class="form-select form-select-sm" style="width: auto;" data-dt-auto-submit data-dt-per-page aria-label="{{ __('core::datatable.per_page') }}">
                                @foreach ($perPageOptions as $opt)
                                    <option value="{{ $opt }}" @selected($state->perPage === $opt)>{{ $opt }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>

                    <!-- Export Dropdown & Header Actions -->
                    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                        @if ($isExportable)
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-light-subtle-border dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-download me-1"></i>{{ __('core::datatable.export') }}
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="min-width: 220px;">
                                    <li><h6 class="dropdown-header small">{{ __('core::datatable.export_current') }}</h6></li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'excel', $state->param('export_scope') => 'current']) }}">
                                            <i class="bi bi-file-earmark-spreadsheet text-success"></i>{{ __('core::datatable.export_excel') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'pdf', $state->param('export_scope') => 'current']) }}" target="_blank">
                                            <i class="bi bi-file-earmark-pdf text-danger"></i>{{ __('core::datatable.export_pdf') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'print', $state->param('export_scope') => 'current']) }}" target="_blank">
                                            <i class="bi bi-printer text-secondary"></i>{{ __('core::datatable.export_print') }}
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><h6 class="dropdown-header small">{{ __('core::datatable.export_all') }}</h6></li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'excel', $state->param('export_scope') => 'all']) }}">
                                            <i class="bi bi-file-earmark-spreadsheet text-success"></i>{{ __('core::datatable.export_excel') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'pdf', $state->param('export_scope') => 'all']) }}" target="_blank">
                                            <i class="bi bi-file-earmark-pdf text-danger"></i>{{ __('core::datatable.export_pdf') }}
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 small" href="{{ $buildUrl([$state->param('export') => 'print', $state->param('export_scope') => 'all']) }}" target="_blank">
                                            <i class="bi bi-printer text-secondary"></i>{{ __('core::datatable.export_print') }}
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        @endif

                        @foreach ($headerActions as $action)
                            <a
                                href="{{ $action->resolveUrl() }}"
                                @if ($action->target) target="{{ $action->target }}" @endif
                                class="btn btn-sm btn-{{ $action->variant }}"
                            >
                                @if ($action->icon)
                                    <i class="bi {{ $action->icon }} me-1"></i>
                                @endif
                                <span>{{ $action->label }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <!-- Collapsible Filters Box (Includes Search + All Filters) -->
                @if ($isSearchable || count($filters) > 0)
                    <div @class(['collapse mt-3', 'show' => $filterErrors !== []]) id="{{ $filterBoxId }}">
                        <div class="border rounded-3 p-3 bg-body-tertiary">
                            <div class="row g-2 align-items-start">
                                @if ($isSearchable)
                                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                        <label class="form-label small fw-medium mb-1">{{ __('core::datatable.search') }}</label>
                                        <div class="input-with-icon">
                                            <i class="bi bi-search input-icon-start"></i>
                                            <input
                                                type="text"
                                                name="{{ $persistInSession ? 'search' : $state->param('search') }}"
                                                value="{{ $state->search }}"
                                                class="form-control form-control-sm has-start-icon"
                                                placeholder="{{ $searchPlaceholder }}"
                                                data-dt-search-input
                                            />
                                        </div>
                                    </div>
                                @endif

                                @foreach ($filters as $filter)
                                    @php
                                        $filterName = $persistInSession ? 'filters['.$filter->key.']' : $state->param('filters').'['.$filter->key.']';
                                        $filterVal = $rawFilterValues[$filter->key] ?? ($state->filters[$filter->key] ?? '');
                                        $filterErr = $filterErrors[$filter->key] ?? null;
                                    @endphp
                                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                        <label class="form-label small fw-medium mb-1">{{ $filter->label }}</label>
                                        @if ($filter->type === 'select')
                                            <select name="{{ $filterName }}" @class(['form-select form-select-sm', 'is-invalid' => filled($filterErr)])>
                                                <option value="">{{ $filter->placeholder ?? __('core::datatable.all') }}</option>
                                                @foreach ($filter->options as $optVal => $optLabel)
                                                    <option value="{{ $optVal }}" @selected((string) $filterVal === (string) $optVal)>{{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($filter->type === 'date')
                                            <input type="date" name="{{ $filterName }}" value="{{ $filterVal }}" @class(['form-control form-control-sm', 'is-invalid' => filled($filterErr)]) />
                                        @else
                                            <input type="text" name="{{ $filterName }}" value="{{ $filterVal }}" @class(['form-control form-control-sm', 'is-invalid' => filled($filterErr)]) placeholder="{{ $filter->placeholder ?? $filter->label }}" />
                                        @endif
                                        @if ($filterErr)
                                            <div class="invalid-feedback d-block" data-vr-feedback="true">
                                                <i class="bi bi-exclamation-circle-fill vr-feedback-icon" aria-hidden="true"></i>
                                                <span>{{ $filterErr }}</span>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach

                                <div class="col-12 col-sm-auto d-flex align-items-center gap-2 pt-sm-4">
                                    <button type="submit" class="btn btn-sm btn-primary">
                                        <i class="bi bi-check2 me-1"></i>{{ __('core::datatable.apply_filters') }}
                                    </button>
                                    @if ($hasActiveFilters)
                                        @if ($persistInSession)
                                            <button type="button" class="btn btn-sm btn-light-subtle-border" data-dt-state-action="reset">
                                                <i class="bi bi-x-circle me-1"></i>{{ __('core::datatable.reset_filters') }}
                                            </button>
                                        @else
                                            <a href="{{ $resetUrl }}" class="btn btn-sm btn-light-subtle-border" data-dt-live-link>
                                                <i class="bi bi-x-circle me-1"></i>{{ __('core::datatable.reset_filters') }}
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </form>

            <!-- Active Filter Badges -->
            @if ($activeFilterChips !== [])
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3" data-dt-active-filters>
                    @foreach ($activeFilterChips as $chip)
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle rounded-pill d-inline-flex align-items-center gap-2 py-1 px-2 fw-normal" style="font-size: 0.78rem;">
                            <span><strong class="fw-semibold">{{ $chip['label'] }}:</strong> {{ $chip['value'] }}</span>
                            @if ($persistInSession)
                                <button
                                    type="button"
                                    class="btn btn-link p-0 border-0 text-primary text-decoration-none d-inline-flex align-items-center"
                                    data-dt-state-action="{{ $chip['action'] }}"
                                    data-dt-filter-key="{{ $chip['filter_key'] }}"
                                    title="{{ __('core::datatable.reset_filters') }}"
                                    aria-label="{{ __('core::datatable.reset_filters') }}"
                                >
                                    <i class="bi bi-x-lg" style="font-size: 0.65rem;"></i>
                                </button>
                            @else
                                <a
                                    href="{{ $chip['remove_url'] }}"
                                    class="text-primary text-decoration-none d-inline-flex align-items-center"
                                    data-dt-live-link
                                    title="{{ __('core::datatable.reset_filters') }}"
                                    aria-label="{{ __('core::datatable.reset_filters') }}"
                                >
                                    <i class="bi bi-x-lg" style="font-size: 0.65rem;"></i>
                                </a>
                            @endif
                        </span>
                    @endforeach

                    @if (count($activeFilterChips) > 1)
                        @if ($persistInSession)
                            <button type="button" class="btn btn-link p-0 small text-muted text-decoration-none ms-1" data-dt-state-action="reset">
                                <i class="bi bi-x-circle me-1"></i>{{ __('core::datatable.reset_filters') }}
                            </button>
                        @else
                            <a href="{{ $resetUrl }}" class="small text-muted text-decoration-none ms-1" data-dt-live-link>
                                <i class="bi bi-x-circle me-1"></i>{{ __('core::datatable.reset_filters') }}
                            </a>
                        @endif
                    @endif
                </div>
            @endif

            <!-- Bulk Actions Bar (Hidden until at least 1 row is checked) -->
            @if ($isSelectable)
                <div class="d-none align-items-center justify-content-between gap-2 mt-3 pt-2 border-top" data-dt-bulk-bar>
                    <span class="small fw-semibold text-primary" data-dt-selected-label></span>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @foreach ($bulkActions as $bulk)
                            <form
                                method="POST"
                                action="{{ $bulk->url }}"
                                class="d-inline"
                                data-dt-bulk-form
                                @if ($bulk->confirmMessage) data-dt-confirm="{{ $bulk->confirmMessage }}" @endif
                            >
                                @csrf
                                @if ($bulk->method !== 'POST')
                                    @method($bulk->method)
                                @endif
                                <div data-dt-bulk-inputs></div>
                                <button type="submit" class="btn btn-sm btn-{{ $bulk->variant }}">
                                    @if ($bulk->icon)
                                        <i class="bi {{ $bulk->icon }} me-1"></i>
                                    @endif
                                    <span>{{ $bulk->label }}</span>
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    @endif

    <!-- Responsive Data Table -->
    <div @class(['card-body pt-3 pb-3' => $showCard])>
        <div class="border rounded-3 overflow-hidden gamino-dt-table-box">
            <div class="table-responsive">
                <table @class(['table table-hover align-middle mb-0', 'table-sm' => $isSimple])>
            <thead class="table-light">
                <tr>
                    @if ($isSelectable)
                        <th style="width: 38px;" class="text-center">
                            <input type="checkbox" class="form-check-input" data-dt-select-all aria-label="Select all" />
                        </th>
                    @endif

                    @foreach ($columns as $col)
                        @php
                            $headerItems = $col->headerItems();
                            $isSorted = $state->sortBy === $col->key;
                            // 3-state sort cycle: unsorted -> desc -> asc -> unsorted
                            if (! $isSorted) {
                                $nextSortKey = $col->key;
                                $nextDir = 'desc';
                            } elseif ($state->sortDir === 'desc') {
                                $nextSortKey = $col->key;
                                $nextDir = 'asc';
                            } else {
                                $nextSortKey = '';
                                $nextDir = '';
                            }
                            $sortUrl = $buildUrl([
                                $state->param('sort') => $nextSortKey !== '' ? $nextSortKey : 'none',
                                $state->param('dir') => $nextDir !== '' ? $nextDir : null,
                                $state->param('page') => null,
                            ]);
                        @endphp
                        <th @class(['text-center' => $col->align === 'center', 'text-end' => $col->align === 'end'])>
                            @if ($headerItems !== [])
                                <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                    @foreach ($headerItems as $item)
                                        @php
                                            $optSorted = $item['sortable'] && $state->sortBy === $item['key'];
                                            if (! $optSorted) {
                                                $optNextSort = $item['key'];
                                                $optNextDir = 'desc';
                                            } elseif ($state->sortDir === 'desc') {
                                                $optNextSort = $item['key'];
                                                $optNextDir = 'asc';
                                            } else {
                                                $optNextSort = '';
                                                $optNextDir = '';
                                            }
                                            $optSortUrl = $buildUrl([
                                                $state->param('sort') => $optNextSort !== '' ? $optNextSort : 'none',
                                                $state->param('dir') => $optNextDir !== '' ? $optNextDir : null,
                                                $state->param('page') => null,
                                            ]);
                                        @endphp
                                        @if (! $loop->first)
                                            <span class="text-muted opacity-50">/</span>
                                        @endif
                                        @if ($item['sortable'])
                                            @if ($persistInSession)
                                                <button
                                                    type="button"
                                                    class="btn btn-link p-0 border-0 text-decoration-none text-reset fw-semibold d-inline-flex align-items-center gap-1"
                                                    style="font-size: inherit;"
                                                    data-dt-state-action="sort"
                                                    data-dt-sort="{{ $optNextSort }}"
                                                    data-dt-dir="{{ $optNextDir }}"
                                                >
                                                    <span @class(['text-primary' => $optSorted])>{{ $item['label'] }}</span>
                                                    @if ($optSorted)
                                                        <i class="bi {{ $state->sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary' }}"></i>
                                                    @else
                                                        <i class="bi bi-arrow-down-up text-muted opacity-50" style="font-size: 0.7rem;"></i>
                                                    @endif
                                                </button>
                                            @else
                                                <a href="{{ $optSortUrl }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1" data-dt-live-link>
                                                    <span @class(['text-primary' => $optSorted])>{{ $item['label'] }}</span>
                                                    @if ($optSorted)
                                                        <i class="bi {{ $state->sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary' }}"></i>
                                                    @else
                                                        <i class="bi bi-arrow-down-up text-muted opacity-50" style="font-size: 0.7rem;"></i>
                                                    @endif
                                                </a>
                                            @endif
                                        @else
                                            <span>{{ $item['label'] }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            @elseif ($col->isSortable)
                                @if ($persistInSession)
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 border-0 text-decoration-none text-reset fw-semibold d-inline-flex align-items-center gap-1"
                                        style="font-size: inherit;"
                                        data-dt-state-action="sort"
                                        data-dt-sort="{{ $nextSortKey }}"
                                        data-dt-dir="{{ $nextDir }}"
                                    >
                                        <span @class(['text-primary' => $isSorted])>{{ $col->label }}</span>
                                        @if ($isSorted)
                                            <i class="bi {{ $state->sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                        @endif
                                    </button>
                                @else
                                    <a href="{{ $sortUrl }}" class="text-decoration-none text-reset d-inline-flex align-items-center gap-1" data-dt-live-link>
                                        <span @class(['text-primary' => $isSorted])>{{ $col->label }}</span>
                                        @if ($isSorted)
                                            <i class="bi {{ $state->sortDir === 'asc' ? 'bi-sort-up text-primary' : 'bi-sort-down text-primary' }}"></i>
                                        @else
                                            <i class="bi bi-arrow-down-up text-muted opacity-50" style="font-size: 0.72rem;"></i>
                                        @endif
                                    </a>
                                @endif
                            @else
                                {{ $col->label }}
                            @endif
                        </th>
                    @endforeach

                    @if ($hasRowActions)
                        <th class="text-end" style="width: 1%; white-space: nowrap;">{{ __('core::datatable.actions') }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($records as $record)
                    @php
                        $recordId = $table->getRecordKey($record);
                    @endphp
                    <tr>
                        @if ($isSelectable)
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input" value="{{ $recordId }}" data-dt-select-row />
                            </td>
                        @endif

                        @foreach ($columns as $col)
                            <td @class(['text-center' => $col->align === 'center', 'text-end' => $col->align === 'end'])>
                                @include('core::components.datatable.cell', ['col' => $col, 'record' => $record, 'isSubCell' => false])
                            </td>
                        @endforeach

                        @if ($hasRowActions)
                            @php
                                $allowedRowActions = array_values(array_filter(
                                    $rowActions,
                                    static fn ($action): bool => $action->isAllowedFor($user, $record),
                                ));
                            @endphp
                            <td class="text-end" style="white-space: nowrap;">
                                @if ($allowedRowActions !== [])
                                    @if ($rowActionsStyle === 'dropdown')
                                        <div class="dropdown d-inline-block">
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-light-subtle-border gamino-dt-actions-trigger d-inline-flex align-items-center gap-2"
                                                data-bs-toggle="dropdown"
                                                data-dt-row-dropdown
                                                aria-expanded="false"
                                            >
                                                <span>{{ __('core::datatable.actions') }}</span>
                                                <i class="bi bi-chevron-down" style="font-size: 0.68rem; opacity: 0.75;"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end gamino-dt-dropdown-menu">
                                                @foreach ($allowedRowActions as $action)
                                                    @php
                                                        $actionUrl = $action->resolveUrl($record);
                                                        $confirmMsg = $action->resolveConfirm($record);
                                                        $tone = $action->resolvedHoverTone();
                                                        $isDanger = $tone === 'danger';
                                                    @endphp
                                                    @if ($isDanger && ! $loop->first)
                                                        <li><hr class="dropdown-divider my-1 opacity-50" /></li>
                                                    @endif
                                                    <li>
                                                        @if ($action->method === 'GET')
                                                            <a
                                                                href="{{ $actionUrl }}"
                                                                @if ($action->target) target="{{ $action->target }}" @endif
                                                                class="dropdown-item gamino-dt-dropdown-item gamino-dt-tone-{{ $tone }}"
                                                            >
                                                                @if ($action->icon)
                                                                    <span class="gamino-dt-item-icon"><i class="bi {{ $action->icon }}"></i></span>
                                                                @endif
                                                                <span>{{ $action->label }}</span>
                                                            </a>
                                                        @else
                                                            <form
                                                                method="POST"
                                                                action="{{ $actionUrl }}"
                                                                @if ($confirmMsg) data-dt-confirm="{{ $confirmMsg }}" @endif
                                                            >
                                                                @csrf
                                                                @if ($action->method !== 'POST')
                                                                    @method($action->method)
                                                                @endif
                                                                <button
                                                                    type="submit"
                                                                    class="dropdown-item gamino-dt-dropdown-item gamino-dt-tone-{{ $tone }}"
                                                                >
                                                                    @if ($action->icon)
                                                                        <span class="gamino-dt-item-icon"><i class="bi {{ $action->icon }}"></i></span>
                                                                    @endif
                                                                    <span>{{ $action->label }}</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @else
                                        <div class="d-inline-flex align-items-center gap-1">
                                            @foreach ($allowedRowActions as $action)
                                                @php
                                                    $actionUrl = $action->resolveUrl($record);
                                                    $confirmMsg = $action->resolveConfirm($record);
                                                @endphp
                                                @if ($action->method === 'GET')
                                                    <a
                                                        href="{{ $actionUrl }}"
                                                        @if ($action->target) target="{{ $action->target }}" @endif
                                                        class="btn btn-sm btn-{{ $action->variant }}"
                                                        title="{{ $action->label }}"
                                                        aria-label="{{ $action->label }}"
                                                    >
                                                        @if ($action->icon)
                                                            <i class="bi {{ $action->icon }}"></i>
                                                        @else
                                                            {{ $action->label }}
                                                        @endif
                                                    </a>
                                                @else
                                                    <form
                                                        method="POST"
                                                        action="{{ $actionUrl }}"
                                                        class="d-inline"
                                                        @if ($confirmMsg) data-dt-confirm="{{ $confirmMsg }}" @endif
                                                    >
                                                        @csrf
                                                        @if ($action->method !== 'POST')
                                                            @method($action->method)
                                                        @endif
                                                        <button
                                                            type="submit"
                                                            class="btn btn-sm btn-{{ $action->variant }}"
                                                            title="{{ $action->label }}"
                                                            aria-label="{{ $action->label }}"
                                                        >
                                                            @if ($action->icon)
                                                                <i class="bi {{ $action->icon }}"></i>
                                                            @else
                                                                {{ $action->label }}
                                                            @endif
                                                        </button>
                                                    </form>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ count($columns) + ($isSelectable ? 1 : 0) + ($hasRowActions ? 1 : 0) }}" class="text-center py-5 text-muted small">
                            <i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>
                            {{ $emptyText }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
            </div>
        </div>
    </div>

    <!-- Pagination Footer -->
    @if ($isPaginated && $paginator->total() > 0)
        <div @class(['card-footer bg-transparent border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-0 pb-3' => $showCard, 'd-flex flex-wrap align-items-center justify-content-between gap-2 mt-2' => ! $showCard])>
            <div class="small text-muted">
                {{ __('core::datatable.showing_summary', [
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                    'total' => $paginator->total(),
                ]) }}
            </div>
            <div data-dt-pagination>
                {{ $paginator->onEachSide(1)->links('pagination::bootstrap-5') }}
            </div>
        </div>
    @endif
</div>
