<?php

namespace Gamino\Panel\Modules\Settings\Support;

use Closure;

class SettingField
{
    public string $type = 'text';

    public bool $translatable = false;

    public bool $ltr = false;

    public mixed $default = null;

    public ?string $hint = null;

    public ?string $placeholder = null;

    public string $col = 'col-12';

    public int $rows = 3;

    /** @var array<string, string>|Closure */
    public array|Closure $options = [];

    /** @var array<int, string> */
    public array $rules = [];

    public function __construct(
        public string $key,
        public string $label,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function translatable(bool $value = true): self
    {
        $this->translatable = $value;

        return $this;
    }

    public function ltr(bool $value = true): self
    {
        $this->ltr = $value;

        return $this;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    public function hint(?string $hint): self
    {
        $this->hint = $hint;

        return $this;
    }

    public function placeholder(?string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function col(string $col): self
    {
        $this->col = $col;

        return $this;
    }

    public function rows(int $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    /**
     * @param  array<string, string>|Closure  $options
     */
    public function options(array|Closure $options): self
    {
        $this->options = $options;

        return $this;
    }

    /**
     * @param  array<int, string>  $rules
     */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /**
     * @return array<string, string>
     */
    public function resolvedOptions(): array
    {
        if ($this->options instanceof Closure) {
            return (array) ($this->options)();
        }

        return $this->options;
    }
}
