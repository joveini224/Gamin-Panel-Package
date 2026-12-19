<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Closure;

class Filter
{
    public string $label;

    public string $type = 'select';

    public ?string $column = null;

    public ?string $placeholder = null;

    /** @var array<string|int, string> */
    public array $options = [];

    public ?Closure $queryCallback = null;

    public ?Closure $collectionCallback = null;

    /** @var array<int, mixed> */
    public array $rules = [];

    /** @var array<string, string> */
    public array $messages = [];

    public function __construct(
        public readonly string $key,
        ?string $label = null,
    ) {
        $this->label = $label ?? ucfirst(str_replace('_', ' ', $key));
    }

    /**
     * @param  array<string|int, string>  $options
     */
    public static function select(string $key, ?string $label = null, array $options = []): self
    {
        $filter = new self($key, $label);
        $filter->type = 'select';
        $filter->options = $options;

        return $filter;
    }

    public static function text(string $key, ?string $label = null): self
    {
        $filter = new self($key, $label);
        $filter->type = 'text';

        return $filter;
    }

    public static function date(string $key, ?string $label = null): self
    {
        $filter = new self($key, $label);
        $filter->type = 'date';

        return $filter;
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function column(string $column): self
    {
        $this->column = $column;

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    /**
     * @param  array<string|int, string>  $options
     */
    public function options(array $options): self
    {
        $this->options = $options;

        return $this;
    }

    public function applyQuery(Closure $callback): self
    {
        $this->queryCallback = $callback;

        return $this;
    }

    public function applyCollection(Closure $callback): self
    {
        $this->collectionCallback = $callback;

        return $this;
    }

    /**
     * Define Laravel validation rules (and optional custom messages) for this filter.
     *
     * @param  string|array<int, mixed>  $rules
     * @param  array<string, string>  $messages
     */
    public function rules(string|array $rules, array $messages = []): self
    {
        $this->rules = is_string($rules) ? explode('|', $rules) : $rules;
        $this->messages = $messages;

        return $this;
    }
}
