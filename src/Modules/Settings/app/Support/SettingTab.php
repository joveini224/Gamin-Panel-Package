<?php

namespace Gamino\Panel\Modules\Settings\Support;

class SettingTab
{
    public ?string $icon = null;

    public ?string $description = null;

    public int $order = 100;

    /** @var array<int, SettingField> */
    public array $fields = [];

    public function __construct(
        public string $key,
        public string $label,
    ) {}

    public static function make(string $key, string $label): self
    {
        return new self($key, $label);
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function order(int $order): self
    {
        $this->order = $order;

        return $this;
    }

    /**
     * @param  array<int, SettingField>  $fields
     */
    public function fields(array $fields): self
    {
        $this->fields = $fields;

        return $this;
    }

    public function addField(SettingField $field): self
    {
        $this->fields[] = $field;

        return $this;
    }
}
