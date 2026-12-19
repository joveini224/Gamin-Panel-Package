<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Closure;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class Action
{
    public string $label;

    public ?string $icon = null;

    public string $variant = 'light-subtle-border';

    public ?string $hoverTone = null;

    public string $method = 'GET';

    public string|Closure|null $url = null;

    /** @var string|array<int, string>|null */
    public string|array|null $permission = null;

    public Closure|bool $visible = true;

    public string|Closure|null $confirmMessage = null;

    public ?string $target = null;

    public function __construct(
        public readonly string $key,
        string $label = '',
    ) {
        $this->label = $label;
    }

    public static function make(string $key, string $label = ''): self
    {
        return new self($key, $label);
    }

    public static function create(string $url, ?string $label = null): self
    {
        return (new self('create', $label ?? __('core::datatable.create')))
            ->icon('bi-plus-lg')
            ->variant('primary')
            ->url($url);
    }

    public static function view(string|Closure $url, ?string $label = null): self
    {
        return (new self('view', $label ?? __('core::datatable.view')))
            ->icon('bi-eye')
            ->variant('light-subtle-border')
            ->hoverTone('info')
            ->url($url);
    }

    public static function edit(string|Closure $url, ?string $label = null): self
    {
        return (new self('edit', $label ?? __('core::datatable.edit')))
            ->icon('bi-pencil-square')
            ->variant('outline-primary')
            ->hoverTone('primary')
            ->url($url);
    }

    public static function delete(string|Closure $url, ?string $label = null): self
    {
        return (new self('delete', $label ?? __('core::datatable.delete')))
            ->icon('bi-trash3')
            ->variant('outline-danger')
            ->hoverTone('danger')
            ->method('DELETE')
            ->url($url)
            ->confirm(__('core::datatable.confirm_delete'));
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function icon(?string $icon): self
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
     * Set the dropdown hover highlight tone: primary | info | success | warning | danger | secondary.
     */
    public function hoverTone(?string $tone): self
    {
        $this->hoverTone = $tone;

        return $this;
    }

    public function resolvedHoverTone(): string
    {
        if ($this->hoverTone !== null && $this->hoverTone !== '') {
            return $this->hoverTone;
        }

        foreach (['danger', 'success', 'warning', 'info', 'primary'] as $tone) {
            if (str_contains($this->variant, $tone)) {
                return $tone;
            }
        }

        return 'secondary';
    }

    public function method(string $method): self
    {
        $this->method = strtoupper($method);

        return $this;
    }

    public function url(string|Closure $url): self
    {
        $this->url = $url;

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

    public function visibleWhen(Closure|bool $condition): self
    {
        $this->visible = $condition;

        return $this;
    }

    public function confirm(string|Closure|null $message): self
    {
        $this->confirmMessage = $message;

        return $this;
    }

    public function target(?string $target): self
    {
        $this->target = $target;

        return $this;
    }

    public function resolveUrl(mixed $record = null): string
    {
        if ($this->url instanceof Closure) {
            return (string) ($this->url)($record);
        }

        return (string) ($this->url ?? '#');
    }

    public function resolveConfirm(mixed $record = null): ?string
    {
        if ($this->confirmMessage instanceof Closure) {
            return (string) ($this->confirmMessage)($record);
        }

        return $this->confirmMessage;
    }

    public function isAllowedFor(?Authenticatable $user, mixed $record = null): bool
    {
        if ($this->visible instanceof Closure) {
            if (! (bool) ($this->visible)($record, $user)) {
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
