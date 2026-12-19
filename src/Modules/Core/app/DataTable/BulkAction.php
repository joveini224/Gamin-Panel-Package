<?php

namespace Gamino\Panel\Modules\Core\DataTable;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class BulkAction
{
    public ?string $icon = null;

    public string $variant = 'outline-danger';

    public string $method = 'DELETE';

    /** @var string|array<int, string>|null */
    public string|array|null $permission = null;

    public ?string $confirmMessage = null;

    public function __construct(
        public readonly string $key,
        public string $label,
        public string $url,
    ) {}

    public static function make(string $key, string $label, string $url): self
    {
        return new self($key, $label, $url);
    }

    public static function delete(string $url, ?string $label = null): self
    {
        return (new self('bulk_delete', $label ?? __('core::datatable.bulk_delete'), $url))
            ->icon('bi-trash3')
            ->variant('outline-danger')
            ->method('DELETE')
            ->confirm(__('core::datatable.confirm_bulk_delete'));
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

    public function method(string $method): self
    {
        $this->method = strtoupper($method);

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

    public function confirm(?string $message): self
    {
        $this->confirmMessage = $message;

        return $this;
    }

    public function isAllowedFor(?Authenticatable $user): bool
    {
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
        } catch (\Throwable) {
            return false;
        }

        return false;
    }
}
