<?php

namespace Gamino\Panel\Modules\Dashboard\Support;

use Closure;
use Illuminate\Support\Facades\Gate;

class DashboardWidget
{
    public string $key;

    public string $title;

    public string $view = '';

    /** @var array<string, mixed>|Closure */
    public array|Closure $data = [];

    public string $col = 'col-12 col-xl-6';

    public ?string $icon = null;

    public ?string $permission = null;

    public int $order = 100;

    public function __construct(string $key, string $title)
    {
        $this->key = $key;
        $this->title = $title;
    }

    public static function make(string $key, string $title): self
    {
        return new self($key, $title);
    }

    /**
     * @param  array<string, mixed>|Closure  $data
     */
    public function view(string $view, array|Closure $data = []): self
    {
        $this->view = $view;
        $this->data = $data;

        return $this;
    }

    public function col(string $col): self
    {
        $this->col = $col;

        return $this;
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function permission(?string $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    public function order(int $order): self
    {
        $this->order = $order;

        return $this;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function resolve(): ?array
    {
        if ($this->view === '') {
            return null;
        }

        if ($this->permission !== null && ! Gate::allows($this->permission)) {
            return null;
        }

        try {
            $resolvedData = $this->data instanceof Closure ? (array) ($this->data)() : $this->data;
        } catch (\Throwable) {
            $resolvedData = [];
        }

        return [
            'key' => $this->key,
            'title' => __($this->title),
            'view' => $this->view,
            'data' => $resolvedData,
            'col' => $this->col,
            'icon' => $this->icon,
            'order' => $this->order,
        ];
    }
}
