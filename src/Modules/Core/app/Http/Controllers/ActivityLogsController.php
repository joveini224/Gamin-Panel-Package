<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Gamino\Panel\Modules\Core\DataTables\ActivityLogsTable;
use Gamino\Panel\Modules\Core\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ActivityLogsController extends Controller
{
    public function index(Request $request, ActivityLogsTable $table): View|StreamedResponse|Response
    {
        if ($export = $table->handleExportIfRequested($request)) {
            return $export;
        }

        return view('core::activity-logs.index', ['table' => $table]);
    }

    public function show(ActivityLog $activityLog): View
    {
        $activityLog->load('user');

        return view('core::activity-logs.show', ['log' => $activityLog]);
    }

    public function destroy(ActivityLog $activityLog): RedirectResponse
    {
        $activityLog->delete();

        return redirect()->route('core.activity-logs.index')
            ->with('success', __('core::activity.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = array_filter((array) $request->input('ids', []));
        ActivityLog::query()->whereIn('id', $ids)->delete();

        return redirect()->route('core.activity-logs.index')
            ->with('success', __('core::activity.deleted'));
    }
}
