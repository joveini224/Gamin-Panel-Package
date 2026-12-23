<?php

namespace Gamino\Panel\Modules\Dashboard\Support;

use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

class DashboardStat
{
    public string $key;

    public string $title;

    public int|string|Closure $value = 0;

    public string|Closure|null $badge = null;

    public ?string $badgeVariant = null;

    public bool $badgeLtr = false;

    public string $icon = 'bi-bar-chart';

    public string $variant = 'primary';

    public ?string $routeName = null;

    /** @var array<string, mixed> */
    public array $routeParams = [];

    public ?string $url = null;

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

    public function value(int|string|Closure $value): self
    {
        $this->value = $value;

        return $this;
    }

    public function badge(string|Closure|null $badge, ?string $variant = null, bool $ltr = false): self
    {
        $this->badge = $badge;
        $this->badgeVariant = $variant;
        $this->badgeLtr = $ltr;

        return $this;
    }

    public function icon(string $icon): self
    {
        $this->icon = $icon;

        return $this;
    }

    public function variant(string $variant): self
    {
        $this->variant = $variant;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function route(string $routeName, array $params = []): self
    {
        $this->routeName = $routeName;
        $this->routeParams = $params;

        return $this;
    }

    public function url(string $url): self
    {
        $this->url = $url;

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
        if ($this->permission !== null && ! Gate::allows($this->permission)) {
            return null;
        }

        try {
            $resolvedValue = $this->value instanceof Closure ? ($this->value)() : $this->value;
        } catch (\Throwable) {
            $resolvedValue = 0;
        }

        try {
            $resolvedBadge = $this->badge instanceof Closure ? ($this->badge)() : $this->badge;
        } catch (\Throwable) {
            $resolvedBadge = null;
        }

        $href = $this->url;
        if ($href === null && $this->routeName !== null && Route::has($this->routeName)) {
            $href = route($this->routeName, $this->routeParams);
        }

        return [
            'key' => $this->key,
            'title' => __($this->title),
            'value' => $resolvedValue,
            'badge' => is_string($resolvedBadge) ? __($resolvedBadge) : $resolvedBadge,
            'badgeVariant' => $this->badgeVariant,
            'badgeLtr' => $this->badgeLtr,
            'icon' => $this->icon,
            'variant' => $this->variant,
            'href' => $href,
            'order' => $this->order,
        ];
    }
}
