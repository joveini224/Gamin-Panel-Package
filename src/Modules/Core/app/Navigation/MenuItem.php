<?php

namespace Gamino\Panel\Modules\Core\Navigation;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

class MenuItem
{
    public string $section = 'main';

    public ?string $icon = null;

    public ?string $route = null;

    /** @var array<string, mixed> */
    public array $routeParams = [];

    public ?string $url = null;

    public ?string $target = null;

    /** @var string|array<int, string>|null */
    public string|array|null $activePattern = null;

    /** @var string|array<int, string>|null */
    public string|array|null $permission = null;

    public string|int|Closure|null $badge = null;

    public string $badgeVariant = 'primary';

    public int $order = 100;

    /** @var array<int, self> */
    public array $children = [];

    public Closure|bool $visible = true;

    public function __construct(
        public readonly string $id,
        public string $label,
    ) {}

    public static function make(string $id, string $label): self
    {
        return new self($id, $label);
    }

    public function section(string $section): self
    {
        $this->section = $section;

        return $this;
    }

    public function icon(?string $icon): self
    {
        $this->icon = $icon;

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
     * @param  string|array<int, string>  $pattern
     */
    public function active(string|array $pattern): self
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

    /**
     * @param  array<int, self>  $children
     */
    public function children(array $children): self
    {
        $this->children = $children;

        return $this;
    }

    public function resolvedLabel(): string
    {
        return __($this->label);
    }

    public function resolvedUrl(): string
    {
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

        return ($value === null || $value === '') ? null : (string) $value;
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
            // Super-admin bypass or standard Spatie permission check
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

    public function isSelfActive(): bool
    {
        if ($this->activePattern !== null) {
            $patterns = is_array($this->activePattern) ? $this->activePattern : [$this->activePattern];

            return request()->routeIs(...$patterns);
        }

        if ($this->route !== null) {
            return request()->routeIs($this->route);
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    public function toArray(array $children = []): array
    {
        $selfActive = $this->isSelfActive();
        $childActive = collect($children)->contains(fn (array $child): bool => (bool) ($child['active'] ?? false));

        return [
            'id' => $this->id,
            'section' => $this->section,
            'label' => $this->resolvedLabel(),
            'icon' => $this->icon,
            'url' => $this->resolvedUrl(),
            'route' => $this->route,
            'target' => $this->target,
            'badge' => $this->resolvedBadge(),
            'badge_variant' => $this->badgeVariant,
            'order' => $this->order,
            'active' => $selfActive || $childActive,
            'self_active' => $selfActive,
            'children' => $children,
        ];
    }
}
