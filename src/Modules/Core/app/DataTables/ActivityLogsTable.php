<?php

namespace Gamino\Panel\Modules\Core\DataTables;

use Gamino\Panel\Modules\Core\DataTable\Action;
use Gamino\Panel\Modules\Core\DataTable\BulkAction;
use Gamino\Panel\Modules\Core\DataTable\Column;
use Gamino\Panel\Modules\Core\DataTable\DataTable;
use Gamino\Panel\Modules\Core\DataTable\Filter;
use Gamino\Panel\Modules\Core\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogsTable extends DataTable
{
    protected ?string $exportTitle = 'activity-logs';

    protected string $rowActionsStyle = 'dropdown';

    public function query(): Builder
    {
        return ActivityLog::query()->with('user')->latest('id');
    }

    public function columns(): array
    {
        return [
            Column::make('id', '#')->sortable()->ltr()->align('center'),
            Column::badge('action', __('core::activity.fields.action'))
                ->sortable()
                ->colors([
                    'created' => 'success',
                    'updated' => 'info',
                    'deleted' => 'danger',
                ])
                ->labels([
                    'created' => __('core::activity.actions.created'),
                    'updated' => __('core::activity.actions.updated'),
                    'deleted' => __('core::activity.actions.deleted'),
                ]),
            Column::make('subject_type', __('core::activity.fields.subject_type'))
                ->resolve(fn (ActivityLog $log): string => $log->subject_type ? class_basename($log->subject_type) : '—'),
            Column::make('subject_label', __('core::activity.fields.subject_label')),
            Column::make('user', __('core::activity.fields.user'))
                ->resolve(fn (ActivityLog $log): string => (string) ($log->user?->name ?? __('core::activity.system'))),
            Column::make('ip_address', __('core::activity.fields.ip_address'))->ltr(),
            Column::date('created_at', __('core::activity.fields.created_at'))->sortable(),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('action', __('core::activity.fields.action'), [
                'created' => __('core::activity.actions.created'),
                'updated' => __('core::activity.actions.updated'),
                'deleted' => __('core::activity.actions.deleted'),
            ]),
            Filter::text('subject_label', __('core::activity.fields.subject_label')),
            Filter::text('ip_address', __('core::activity.fields.ip_address')),
            Filter::date('created_at', __('core::activity.fields.created_at')),
        ];
    }

    public function rowActions(): array
    {
        return [
            Action::view(fn (ActivityLog $log): string => route('core.activity-logs.show', $log), __('core::activity.view'))
                ->permission('activity_logs.view'),
            Action::delete(fn (ActivityLog $log): string => route('core.activity-logs.destroy', $log), __('core::activity.delete'))
                ->permission('activity_logs.delete'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            BulkAction::delete(route('core.activity-logs.bulk-destroy'), __('core::activity.delete_selected'))
                ->permission('activity_logs.delete'),
        ];
    }
}
