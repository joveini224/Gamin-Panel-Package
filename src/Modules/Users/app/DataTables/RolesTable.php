<?php

namespace Gamino\Panel\Modules\Users\DataTables;

use Gamino\Panel\Modules\Core\DataTable\Action;
use Gamino\Panel\Modules\Core\DataTable\BulkAction;
use Gamino\Panel\Modules\Core\DataTable\Column;
use Gamino\Panel\Modules\Core\DataTable\DataTable;
use Gamino\Panel\Modules\Core\DataTable\Filter;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;

class RolesTable extends DataTable
{
    protected ?string $exportTitle = 'roles-list';

    protected string $rowActionsStyle = 'dropdown';

    public function query(): Builder
    {
        return Role::query()->withCount(['permissions', 'users']);
    }

    public function columns(): array
    {
        return [
            Column::make('id', '#')
                ->sortable()
                ->ltr()
                ->align('center'),

            Column::badge('name', __('users::roles.fields.name'))
                ->sortable()
                ->searchable()
                ->colors([
                    'super-admin' => 'danger',
                    'admin' => 'primary',
                    'user' => 'secondary',
                ]),

            Column::make('permissions_count', __('users::roles.fields.permissions_count'))
                ->sortable()
                ->align('center'),

            Column::make('users_count', __('users::roles.fields.users_count'))
                ->sortable()
                ->align('center'),

            Column::date('created_at', __('users::roles.fields.created_at'))
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::text('name', __('users::roles.fields.name')),
        ];
    }

    public function headerActions(): array
    {
        return [
            Action::create(route('roles.create'), __('users::roles.actions.create'))
                ->permission('roles.create'),
        ];
    }

    public function rowActions(): array
    {
        return [
            Action::view(fn (Role $role): string => route('roles.show', $role))
                ->permission('roles.view'),

            Action::edit(fn (Role $role): string => route('roles.edit', $role))
                ->permission('roles.update'),

            Action::make('permissions', __('users::roles.tabs.permissions'))
                ->icon('bi-shield-check')
                ->variant('outline-secondary')
                ->hoverTone('warning')
                ->url(fn (Role $role): string => route('roles.permissions', $role))
                ->permission('roles.update'),

            Action::delete(fn (Role $role): string => route('roles.destroy', $role))
                ->permission('roles.delete')
                ->visibleWhen(fn (Role $role): bool => $role->name !== 'super-admin')
                ->confirm(fn (Role $role): string => __('users::roles.confirm_delete', ['name' => $role->name])),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::delete(route('roles.bulk-destroy'))
                ->permission('roles.delete'),
        ];
    }
}
