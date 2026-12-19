<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use BackedEnum;
use Closure;
use DateTimeInterface;
use UnitEnum;

class Column
{
    public string $label;

    public string $type = 'text';

    public bool $isSortable = false;

    public bool $isSearchable = false;

    public ?string $sortColumn = null;

    public ?string $searchColumn = null;

    public ?Closure $sortCallback = null;

    public ?Closure $searchCallback = null;

    public ?Closure $resolver = null;

    public ?Closure $formatter = null;

    public ?Closure $exportFormatter = null;

    public ?Closure $srcResolver = null;

    public ?Closure $fallbackResolver = null;

    public ?Closure $subtitleResolver = null;

    /** @var array<string, string> */
    public array $badgeColors = [];

    /** @var array<string, string> */
    public array $badgeLabels = [];

    public ?string $defaultBadgeColor = null;

    public bool $useAutoColors = false;

    /** @var array<int, string> */
    public array $colorPalette = ['primary', 'info', 'success', 'warning', 'secondary', 'danger'];

    public ?Closure $colorResolver = null;

    public ?Closure $labelResolver = null;

    public bool $stackInline = false;

    public bool $showSubLabels = false;

    public string $dateFormat = 'Y-m-d H:i';

    public int $imageSize = 40;

    public bool $imageRounded = true;

    public bool $ltr = false;

    public string $align = 'start';

    public bool $isExportable = true;

    public ?string $emptyText = '—';

    /** @var array<int, self> */
    public array $subColumns = [];

    /** @var array<string, string> */
    public array $sortFields = [];

    public function __construct(
        public readonly string $key,
        ?string $label = null,
    ) {
        $this->label = $label ?? ucfirst(str_replace('_', ' ', $key));
    }

    public static function make(string $key, ?string $label = null): self
    {
        return new self($key, $label);
    }

    public static function avatar(string $key, ?string $label = null): self
    {
        $col = new self($key, $label);
        $col->type = 'avatar';
        $col->isExportable = false;

        return $col;
    }

    public static function image(string $key, ?string $label = null): self
    {
        $col = new self($key, $label);
        $col->type = 'image';
        $col->isExportable = false;

        return $col;
    }

    public static function badge(string $key, ?string $label = null): self
    {
        $col = new self($key, $label);
        $col->type = 'badge';

        return $col;
    }

    public static function badges(string $key, ?string $label = null): self
    {
        $col = new self($key, $label);
        $col->type = 'badges';

        return $col;
    }

    public static function boolean(string $key, ?string $label = null): self
    {
        $col = new self($key, $label);
        $col->type = 'boolean';

        return $col;
    }

    public static function date(string $key, ?string $label = null, string $format = 'Y-m-d H:i'): self
    {
        $col = new self($key, $label);
        $col->type = 'date';
        $col->dateFormat = $format;
        $col->ltr = true;

        return $col;
    }

    /**
     * Combine multiple columns into a single column while keeping each sub-column's title and sorting independent.
     * Supports both Column::stack([$col1, $col2]) and Column::stack('key', 'label', [$col1, $col2]).
     *
     * @param  array<int, self>|string  $fieldsOrKey
     * @param  array<int, self>  $fields
     */
    public static function stack(array|string $fieldsOrKey, ?string $label = null, array $fields = []): self
    {
        if (is_array($fieldsOrKey)) {
            $subCols = array_values($fieldsOrKey);
            $key = implode('_', array_map(static fn (self $c): string => $c->key, $subCols)) ?: 'stack';
            $autoLabel = implode(' / ', array_map(static fn (self $c): string => $c->label, $subCols));

            $col = new self($key, $autoLabel);
            $col->type = 'stack';
            $col->subColumns = $subCols;

            return $col;
        }

        $col = new self($fieldsOrKey, $label);
        $col->type = 'stack';
        $col->subColumns = array_values($fields);
        if ($label === null && $col->subColumns !== []) {
            $col->label = implode(' / ', array_map(static fn (self $c): string => $c->label, $col->subColumns));
        }

        return $col;
    }

    /**
     * Display stacked sub-columns inline (side-by-side) instead of vertically.
     */
    public function inline(bool $inline = true): self
    {
        $this->stackInline = $inline;

        return $this;
    }

    /**
     * Prefix each stacked sub-column value with its label inside the cell.
     */
    public function showSubLabels(bool $show = true): self
    {
        $this->showSubLabels = $show;

        return $this;
    }

    /**
     * Set sub-columns for a stacked column.
     *
     * @param  array<int, self>  $fields
     */
    public function fields(array $fields): self
    {
        $this->subColumns = array_values($fields);

        return $this;
    }

    /**
     * Define multiple independent sortable fields in this column's header (e.g. ['name' => 'Name', 'email' => 'Email']).
     *
     * @param  array<string, string>  $fields
     */
    public function sortByFields(array $fields): self
    {
        $this->sortFields = $fields;

        return $this;
    }

    /**
     * Get all header items (titles + independent sortability) for multi-field or stacked columns.
     *
     * @return array<int, array{key: string, label: string, sortable: bool}>
     */
    public function headerItems(): array
    {
        if ($this->sortFields !== []) {
            $items = [];
            foreach ($this->sortFields as $fieldKey => $fieldLabel) {
                $items[] = [
                    'key' => (string) $fieldKey,
                    'label' => (string) $fieldLabel,
                    'sortable' => true,
                ];
            }

            return $items;
        }

        if ($this->subColumns !== []) {
            $items = [];
            foreach ($this->subColumns as $sub) {
                $items[] = [
                    'key' => $sub->key,
                    'label' => $sub->label,
                    'sortable' => $sub->isSortable,
                ];
            }

            return $items;
        }

        return [];
    }

    /**
     * Get all sortable options to render in this column's header.
     *
     * @return array<int, array{key: string, label: string}>
     */
    public function headerSortOptions(): array
    {
        $options = [];
        foreach ($this->headerItems() as $item) {
            if ($item['sortable']) {
                $options[] = ['key' => $item['key'], 'label' => $item['label']];
            }
        }

        return $options;
    }

    /**
     * Resolve if this column (or one of its sub-columns / sortFields) handles sorting for $sortKey.
     *
     * @return array{column: string, callback: ?Closure}|null
     */
    public function resolveSortTarget(string $sortKey): ?array
    {
        if ($this->isSortable && $this->key === $sortKey) {
            return [
                'column' => $this->sortColumn ?? $this->key,
                'callback' => $this->sortCallback,
            ];
        }

        if (array_key_exists($sortKey, $this->sortFields)) {
            return [
                'column' => $sortKey,
                'callback' => null,
            ];
        }

        foreach ($this->subColumns as $sub) {
            if ($sub->isSortable && $sub->key === $sortKey) {
                return [
                    'column' => $sub->sortColumn ?? $sub->key,
                    'callback' => $sub->sortCallback,
                ];
            }
        }

        return null;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function sortable(bool|string|Closure $sortable = true): self
    {
        if ($sortable instanceof Closure) {
            $this->isSortable = true;
            $this->sortCallback = $sortable;
        } elseif (is_string($sortable)) {
            $this->isSortable = true;
            $this->sortColumn = $sortable;
        } else {
            $this->isSortable = $sortable;
        }

        return $this;
    }

    public function searchable(bool|string|Closure $searchable = true): self
    {
        if ($searchable instanceof Closure) {
            $this->isSearchable = true;
            $this->searchCallback = $searchable;
        } elseif (is_string($searchable)) {
            $this->isSearchable = true;
            $this->searchColumn = $searchable;
        } else {
            $this->isSearchable = $searchable;
        }

        return $this;
    }

    public function resolve(Closure $resolver): self
    {
        $this->resolver = $resolver;

        return $this;
    }

    public function format(Closure $formatter): self
    {
        $this->formatter = $formatter;

        return $this;
    }

    public function exportFormat(Closure $formatter): self
    {
        $this->exportFormatter = $formatter;

        return $this;
    }

    public function exportable(bool $exportable = true): self
    {
        $this->isExportable = $exportable;

        return $this;
    }

    public function src(Closure $resolver): self
    {
        $this->srcResolver = $resolver;

        return $this;
    }

    public function fallback(Closure $resolver): self
    {
        $this->fallbackResolver = $resolver;

        return $this;
    }

    public function subtitle(Closure $resolver): self
    {
        $this->subtitleResolver = $resolver;

        return $this;
    }

    /**
     * Set a single default Bootstrap color variant for all badges in this column.
     */
    public function color(string $color): self
    {
        $this->defaultBadgeColor = $color;

        return $this;
    }

    /**
     * Automatically assign a deterministic color from a palette for each distinct badge value.
     *
     * @param  array<int, string>|null  $palette
     */
    public function autoColors(?array $palette = null): self
    {
        $this->useAutoColors = true;
        if ($palette !== null && $palette !== []) {
            $this->colorPalette = array_values($palette);
        }

        return $this;
    }

    /**
     * Dynamically resolve badge color via Closure(mixed $value, mixed $record): string.
     */
    public function colorUsing(Closure $resolver): self
    {
        $this->colorResolver = $resolver;

        return $this;
    }

    /**
     * Dynamically resolve badge label via Closure(mixed $value, mixed $record): string.
     */
    public function labelUsing(Closure $resolver): self
    {
        $this->labelResolver = $resolver;

        return $this;
    }

    /**
     * @param  array<string, string>  $colors
     */
    public function colors(array $colors): self
    {
        $this->badgeColors = $colors;

        return $this;
    }

    /**
     * @param  array<string, string>  $labels
     */
    public function labels(array $labels): self
    {
        $this->badgeLabels = $labels;

        return $this;
    }

    /**
     * Resolve the Bootstrap variant color for a single badge value.
     */
    public function resolveBadgeColor(mixed $rawValue, mixed $record, string $fallback = 'secondary'): string
    {
        if ($this->colorResolver !== null) {
            $resolved = ($this->colorResolver)($rawValue, $record);
            if (is_string($resolved) && $resolved !== '') {
                return $resolved;
            }
        }

        $key = $this->normalizeScalarKey($rawValue);

        if (isset($this->badgeColors[$key])) {
            return $this->badgeColors[$key];
        }

        if ($rawValue instanceof UnitEnum && method_exists($rawValue, 'color')) {
            $enumColor = $rawValue->color();
            if (is_string($enumColor) && $enumColor !== '') {
                return $enumColor;
            }
        }

        if ($this->useAutoColors && $this->colorPalette !== []) {
            $index = abs(crc32($key)) % count($this->colorPalette);

            return $this->colorPalette[$index];
        }

        if ($this->defaultBadgeColor !== null) {
            return $this->defaultBadgeColor;
        }

        return $fallback;
    }

    /**
     * Resolve the display label for a single badge value.
     */
    public function resolveBadgeLabel(mixed $rawValue, mixed $record): string
    {
        if ($this->labelResolver !== null) {
            return (string) ($this->labelResolver)($rawValue, $record);
        }

        $key = $this->normalizeScalarKey($rawValue);

        if (isset($this->badgeLabels[$key])) {
            return $this->badgeLabels[$key];
        }

        if ($rawValue instanceof UnitEnum && method_exists($rawValue, 'label')) {
            return (string) $rawValue->label();
        }

        return $key !== '' ? $key : (string) ($this->emptyText ?? '—');
    }

    private function normalizeScalarKey(mixed $value): string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        return (string) $value;
    }

    public function size(int $px): self
    {
        $this->imageSize = $px;

        return $this;
    }

    public function rounded(bool $rounded = true): self
    {
        $this->imageRounded = $rounded;

        return $this;
    }

    public function ltr(bool $ltr = true): self
    {
        $this->ltr = $ltr;

        return $this;
    }

    public function align(string $align): self
    {
        $this->align = $align;

        return $this;
    }

    public function resolveRawValue(mixed $record): mixed
    {
        if ($this->resolver !== null) {
            return ($this->resolver)($record);
        }

        return data_get($record, $this->key);
    }

    public function resolvePlainValue(mixed $record): string
    {
        if ($this->exportFormatter !== null) {
            return (string) ($this->exportFormatter)($record);
        }

        if ($this->formatter !== null) {
            return trim(strip_tags((string) ($this->formatter)($record)));
        }

        if ($this->type === 'stack' && $this->subColumns !== []) {
            $parts = [];
            foreach ($this->subColumns as $sub) {
                $val = $sub->resolvePlainValue($record);
                if ($val !== '' && $val !== $sub->emptyText) {
                    $parts[] = $val;
                }
            }

            return $parts !== [] ? implode(' — ', $parts) : (string) $this->emptyText;
        }

        $raw = $this->resolveRawValue($record);

        if ($this->type === 'boolean') {
            return $raw ? __('core::datatable.yes') : __('core::datatable.no');
        }

        if ($this->type === 'badge') {
            return $this->resolveBadgeLabel($raw, $record);
        }

        if ($this->type === 'badges') {
            $items = is_iterable($raw) ? collect($raw)->all() : ($raw !== null ? [$raw] : []);
            $labels = array_map(fn (mixed $item): string => $this->resolveBadgeLabel($item, $record), $items);

            return $labels !== [] ? implode('، ', $labels) : (string) $this->emptyText;
        }

        if ($this->type === 'date') {
            if ($raw instanceof DateTimeInterface) {
                return $raw->format($this->dateFormat);
            }

            return filled($raw) ? (string) $raw : (string) $this->emptyText;
        }

        if ($raw instanceof BackedEnum) {
            return method_exists($raw, 'label') ? (string) $raw->label() : (string) $raw->value;
        }

        if ($raw instanceof UnitEnum) {
            return method_exists($raw, 'label') ? (string) $raw->label() : $raw->name;
        }

        return ($raw === null || $raw === '') ? (string) $this->emptyText : (string) $raw;
    }
}
