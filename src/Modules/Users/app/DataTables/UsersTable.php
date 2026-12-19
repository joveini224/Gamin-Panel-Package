<?php

namespace Gamino\Panel\Modules\Users\DataTables;

use Gamino\Panel\Modules\Core\DataTable\Action;
use Gamino\Panel\Modules\Core\DataTable\BulkAction;
use Gamino\Panel\Modules\Core\DataTable\Column;
use Gamino\Panel\Modules\Core\DataTable\DataTable;
use Gamino\Panel\Modules\Core\DataTable\Filter;
use Gamino\Panel\Support\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

class UsersTable extends DataTable
{
    protected ?string $exportTitle = 'users-list';

    protected string $rowActionsStyle = 'dropdown';

    public function query(): Builder
    {
        $userModel = Panel::userModel();

        return $userModel::query()->with(['roles', 'media']);
    }

    public function columns(): array
    {
        return [
            Column::make('id', '#')
                ->sortable()
                ->ltr()
                ->align('center'),

            Column::stack([
                Column::avatar('name', __('users::users.fields.name'))
                    ->sortable()
                    ->src(fn (Model $user): ?string => method_exists($user, 'avatarUrl') ? $user->avatarUrl('thumb') : null)
                    ->fallback(fn (Model $user): string => (string) $user->name),

                Column::make('email', __('users::users.fields.email'))
                    ->sortable()
                    ->ltr(),
            ]),

            Column::badges('roles', __('users::users.fields.roles'))
                ->resolve(fn (Model $user): array => $user->roles->pluck('name')->all())
                ->autoColors()
                ->colors([
                    'super-admin' => 'danger',
                ]),

            Column::badge('email_verified_at', __('users::users.fields.status'))
                ->sortable()
                ->resolve(fn (Model $user): string => $user->email_verified_at ? 'verified' : 'unverified')
                ->colors([
                    'verified' => 'success',
                    'unverified' => 'warning',
                ])
                ->labels([
                    'verified' => __('users::users.status.verified'),
                    'unverified' => __('users::users.status.unverified'),
                ]),

            Column::date('created_at', __('users::users.fields.created_at'))
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        $roleOptions = Role::query()->orderBy('name')->pluck('name', 'name')->all();

        return [
            Filter::text('name', __('users::users.fields.name'))
                ->rules(['string', 'min:2', 'max:100']),

            Filter::text('email', __('users::users.fields.email'))
                ->rules(['string', 'max:255', 'email']),

            Filter::select('role', __('users::users.fields.roles'), $roleOptions)
                ->placeholder(__('users::users.filters.role'))
                ->applyQuery(fn (Builder $q, mixed $val) => $q->whereHas('roles', fn (Builder $rq) => $rq->where('name', $val))),

            Filter::select('status', __('users::users.fields.status'), [
                'verified' => __('users::users.status.verified'),
                'unverified' => __('users::users.status.unverified'),
            ])
                ->placeholder(__('users::users.filters.status'))
                ->applyQuery(fn (Builder $q, mixed $val) => $val === 'verified'
                    ? $q->whereNotNull('email_verified_at')
                    : $q->whereNull('email_verified_at')),
        ];
    }

    public function headerActions(): array
    {
        return [
            Action::create(route('users.create'), __('users::users.actions.create'))
                ->permission('users.create'),
        ];
    }

    public function rowActions(): array
    {
        return [
            Action::view(fn (Model $user): string => route('users.show', $user))
                ->permission('users.view'),

            Action::edit(fn (Model $user): string => route('users.edit', $user))
                ->permission('users.update'),

            Action::make('permissions', __('users::users.tabs.permissions'))
                ->icon('bi-shield-check')
                ->variant('outline-secondary')
                ->hoverTone('warning')
                ->url(fn (Model $user): string => route('users.permissions', $user))
                ->permission('users.update'),

            Action::delete(fn (Model $user): string => route('users.destroy', $user))
                ->permission('users.delete')
                ->visibleWhen(fn (Model $user): bool => $user->getKey() !== auth()->id())
                ->confirm(fn (Model $user): string => __('users::users.confirm_delete', ['name' => $user->name])),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::delete(route('users.bulk-destroy'))
                ->permission('users.delete'),
        ];
    }
}
