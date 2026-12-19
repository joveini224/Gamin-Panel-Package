<?php

namespace Gamino\Panel\Modules\Users\Support;

use Gamino\Panel\Modules\Core\Navigation\TabItem;
use Gamino\Panel\Modules\Core\Navigation\TabNav;
use Illuminate\Database\Eloquent\Model;

class UserTabs
{
    public static function for(Model $user): TabNav
    {
        return TabNav::make([
            TabItem::make('show', 'users::users.tabs.details')
                ->icon('bi-person-vcard')
                ->description('users::users.tabs.details_desc')
                ->route('users.show', ['user' => $user])
                ->active('users.show')
                ->permission('users.view')
                ->order(10),

            TabItem::make('edit', 'users::users.tabs.edit')
                ->icon('bi-pencil-square')
                ->description('users::users.tabs.edit_desc')
                ->route('users.edit', ['user' => $user])
                ->active('users.edit')
                ->permission('users.update')
                ->order(20),

            TabItem::make('permissions', 'users::users.tabs.permissions')
                ->icon('bi-shield-check')
                ->description('users::users.tabs.permissions_desc')
                ->route('users.permissions', ['user' => $user])
                ->active(['users.permissions', 'users.permissions.update'])
                ->permission('users.update')
                ->badge(fn (): int => $user->getAllPermissions()->count(), 'info')
                ->order(30),
        ])
            ->title($user->name)
            ->subtitle($user->email)
            ->icon('bi-person-circle');
    }
}
