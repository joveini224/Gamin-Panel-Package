<?php

namespace Gamino\Panel\Modules\Users\Support;

use Gamino\Panel\Modules\Core\Navigation\TabItem;
use Gamino\Panel\Modules\Core\Navigation\TabNav;
use Spatie\Permission\Models\Role;

class RoleTabs
{
    public static function for(Role $role): TabNav
    {
        return TabNav::make([
            TabItem::make('show', 'users::roles.tabs.details')
                ->icon('bi-shield')
                ->description('users::roles.tabs.details_desc')
                ->route('roles.show', ['role' => $role])
                ->active('roles.show')
                ->permission('roles.view')
                ->order(10),

            TabItem::make('edit', 'users::roles.tabs.edit')
                ->icon('bi-pencil-square')
                ->description('users::roles.tabs.edit_desc')
                ->route('roles.edit', ['role' => $role])
                ->active('roles.edit')
                ->permission('roles.update')
                ->order(20),

            TabItem::make('permissions', 'users::roles.tabs.permissions')
                ->icon('bi-shield-check')
                ->description('users::roles.tabs.permissions_desc')
                ->route('roles.permissions', ['role' => $role])
                ->active(['roles.permissions', 'roles.permissions.update'])
                ->permission('roles.update')
                ->badge(fn (): int => $role->permissions()->count(), 'info')
                ->order(30),
        ])
            ->title($role->name)
            ->subtitle($role->guard_name)
            ->icon('bi-shield-lock');
    }
}
