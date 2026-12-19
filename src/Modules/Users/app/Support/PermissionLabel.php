<?php

namespace Gamino\Panel\Modules\Users\Support;

use Illuminate\Support\Facades\Lang;

class PermissionLabel
{
    public static function group(string $group): string
    {
        $key = "users::permissions.groups.{$group}";
        if (Lang::has($key)) {
            return __($key);
        }

        $moduleKey = "{$group}::permissions.group";
        if (Lang::has($moduleKey)) {
            return __($moduleKey);
        }

        return ucfirst(str_replace(['_', '-'], ' ', $group));
    }

    public static function item(string $permission): string
    {
        $items = __('users::permissions.items');
        if (is_array($items) && isset($items[$permission])) {
            return (string) $items[$permission];
        }

        if (str_contains($permission, '.')) {
            [$group, $action] = explode('.', $permission, 2);

            $moduleKey = "{$group}::permissions.{$action}";
            if (Lang::has($moduleKey)) {
                return __($moduleKey);
            }

            $actionKey = "users::permissions.actions.{$action}";
            if (Lang::has($actionKey)) {
                return __($actionKey).' '.self::group($group);
            }
        }

        return $permission;
    }
}
