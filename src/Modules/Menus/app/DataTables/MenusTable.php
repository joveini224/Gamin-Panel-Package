<?php

namespace Gamino\Panel\Modules\Menus\DataTables;

use Gamino\Panel\Modules\Core\DataTable\Action;
use Gamino\Panel\Modules\Core\DataTable\BulkAction;
use Gamino\Panel\Modules\Core\DataTable\Column;
use Gamino\Panel\Modules\Core\DataTable\DataTable;
use Gamino\Panel\Modules\Core\DataTable\Filter;
use Gamino\Panel\Modules\Menus\Models\Menu;
use Illuminate\Database\Eloquent\Builder;

class MenusTable extends DataTable
{
    protected ?string $exportTitle = 'menus-list';

    protected string $rowActionsStyle = 'dropdown';

    public function query(): Builder
    {
        return Menu::query()->withCount('items');
    }

    public function columns(): array
    {
        $locationLabels = $this->locationOptions();

        return [
            Column::make('id', '#')
                ->sortable()
                ->ltr()
                ->align('center'),

            Column::stack([
                Column::make('name', __('menus::menus.fields.name'))
                    ->sortable(),

                Column::make('slug', __('menus::menus.fields.slug'))
                    ->sortable()
                    ->ltr(),
            ]),

            Column::badge('location', __('menus::menus.fields.location'))
                ->sortable()
                ->resolve(fn (Menu $menu): string => $menu->location ?: 'custom')
                ->colors([
                    'header' => 'primary',
                    'footer' => 'info',
                    'sidebar' => 'warning',
                    'mobile' => 'success',
                    'custom' => 'secondary',
                ])
                ->labels($locationLabels),

            Column::make('items_count', __('menus::menus.fields.items_count'))
                ->sortable()
                ->align('center'),

            Column::badge('is_active', __('menus::menus.fields.is_active'))
                ->sortable()
                ->resolve(fn (Menu $menu): string => $menu->is_active ? 'active' : 'inactive')
                ->colors([
                    'active' => 'success',
                    'inactive' => 'secondary',
                ])
                ->labels([
                    'active' => __('menus::menus.status.active'),
                    'inactive' => __('menus::menus.status.inactive'),
                ]),

            Column::date('created_at', __('menus::menus.fields.created_at'))
                ->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::text('name', __('menus::menus.fields.name'))
                ->rules(['string', 'max:150']),

            Filter::text('slug', __('menus::menus.fields.slug'))
                ->rules(['string', 'max:100']),

            Filter::select('location', __('menus::menus.fields.location'), $this->locationOptions())
                ->placeholder(__('menus::menus.filters.location')),

            Filter::select('is_active', __('menus::menus.fields.is_active'), [
                '1' => __('menus::menus.status.active'),
                '0' => __('menus::menus.status.inactive'),
            ])
                ->placeholder(__('menus::menus.filters.status'))
                ->applyQuery(fn (Builder $q, mixed $val) => $q->where('is_active', (bool) $val)),
        ];
    }

    public function headerActions(): array
    {
        return [
            Action::create(route('menus.create'), __('menus::menus.actions.create'))
                ->permission('menus.create'),
        ];
    }

    public function rowActions(): array
    {
        return [
            Action::make('builder', __('menus::menus.actions.builder'))
                ->icon('bi-diagram-3')
                ->variant('outline-primary')
                ->hoverTone('primary')
                ->url(fn (Menu $menu): string => route('menus.builder', $menu))
                ->permission('menus.update'),

            Action::edit(fn (Menu $menu): string => route('menus.edit', $menu))
                ->permission('menus.update'),

            Action::delete(fn (Menu $menu): string => route('menus.destroy', $menu))
                ->permission('menus.delete')
                ->confirm(fn (Menu $menu): string => __('menus::menus.confirm_delete', ['name' => $menu->name])),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::delete(route('menus.bulk-destroy'))
                ->permission('menus.delete'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function locationOptions(): array
    {
        $options = [];
        foreach ((array) config('menus.locations', []) as $key => $translationKey) {
            $options[(string) $key] = __((string) $translationKey);
        }

        return $options;
    }
}
