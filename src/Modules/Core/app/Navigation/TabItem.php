<?php

namespace Gamino\Panel\Modules\Core\Navigation;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class TabItem
{
    public ?string $icon = null;

    public ?string $description = null;

    public ?string $route = null;

    /** @var array<string, mixed> */
    public array $routeParams = [];

    public ?string $url = null;

    public ?string $target = null;

    /** @var bool|string|array<int, string>|null */
    public bool|string|array|null $activePattern = null;

    /** @var string|array<int, string>|null */
    public string|array|null $permission = null;

    public string|int|Closure|null $badge = null;

    public string $badgeVariant = 'primary';

    public int $order = 100;

    public Closure|bool $visible = true;

    public bool $isDisabled = false;

    public function __construct(
        public readonly string $key,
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

    /**
     * @param  array<string, mixed>  $params
     */
    public function route(string $route, array $params = []): self
    {
        $this->route = $route;
        $this->routeParams = $params;

        return $this;
    }

    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    public function target(?string $target): self
    {
        $this->target = $target;

        return $this;
    }

    /**
     * @param  bool|string|array<int, string>  $pattern
     */
    public function active(bool|string|array $pattern): self
    {
        $this->activePattern = $pattern;

        return $this;
    }

    /**
     * @param  string|array<int, string>|null  $permission
     */
    public function permission(string|array|null $permission): self
    {
        $this->permission = $permission;

        return $this;
    }

    public function badge(string|int|Closure|null $badge, string $variant = 'primary'): self
    {
        $this->badge = $badge;
        $this->badgeVariant = $variant;

        return $this;
    }

    public function order(int $order): self
    {
        $this->order = $order;

        return $this;
    }

    public function visibleWhen(Closure|bool $condition): self
    {
        $this->visible = $condition;

        return $this;
    }

    public function disabled(bool $disabled = true): self
    {
        $this->isDisabled = $disabled;

        return $this;
    }

    public function resolvedLabel(): string
    {
        return __($this->label);
    }

    public function resolvedDescription(): ?string
    {
        return $this->description !== null ? __($this->description) : null;
    }

    public function resolvedUrl(): string
    {
        if ($this->isDisabled) {
            return '#';
        }

        if ($this->url !== null) {
            return $this->url;
        }

        if ($this->route !== null && Route::has($this->route)) {
            return route($this->route, $this->routeParams);
        }

        return '#';
    }

    public function resolvedBadge(): ?string
    {
        if ($this->badge === null) {
            return null;
        }

        $value = $this->badge instanceof Closure ? ($this->badge)() : $this->badge;

        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    public function isActive(): bool
    {
        if (is_bool($this->activePattern)) {
            return $this->activePattern;
        }

        if ($this->activePattern !== null) {
            $patterns = is_array($this->activePattern) ? $this->activePattern : [$this->activePattern];
            foreach ($patterns as $pattern) {
                if (request()->routeIs($pattern)) {
                    return true;
                }
            }

            return false;
        }

        if ($this->route !== null && request()->routeIs($this->route)) {
            return true;
        }

        if ($this->url !== null) {
            $currentPath = '/'.ltrim(request()->path(), '/');
            $targetPath = '/'.ltrim((string) parse_url($this->url, PHP_URL_PATH), '/');

            return $targetPath !== '/' && $currentPath === $targetPath;
        }

        return false;
    }

    public function isVisibleFor(?Authenticatable $user): bool
    {
        if ($this->visible instanceof Closure) {
            if (! (bool) ($this->visible)($user)) {
                return false;
            }
        } elseif (! $this->visible) {
            return false;
        }

        if ($this->permission === null || $this->permission === []) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        if ($user instanceof Model && ! $user->exists) {
            return false;
        }

        try {
            if (method_exists($user, 'hasRole') && $user->hasRole('super-admin')) {
                return true;
            }

            $permissions = is_array($this->permission) ? $this->permission : [$this->permission];

            if (method_exists($user, 'hasAnyPermission')) {
                return $user->hasAnyPermission($permissions);
            }

            foreach ($permissions as $perm) {
                if (method_exists($user, 'can') && $user->can($perm)) {
                    return true;
                }
            }
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
