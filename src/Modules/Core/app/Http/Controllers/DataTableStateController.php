<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DataTableStateController extends Controller
{
    public function update(Request $request): JsonResponse|RedirectResponse
    {
        $tableKey = trim((string) $request->input('table_key', ''));
        if ($tableKey === '' || ! preg_match('/^[a-f0-9]{32}$/', $tableKey)) {
            abort(422, 'Invalid table key.');
        }

        $sessionKey = "datatable_state.{$tableKey}";
        $state = (array) $request->session()->get($sessionKey, []);
        $action = (string) $request->input('action', 'apply');

        if ($action === 'reset') {
            unset($state['search'], $state['filters']);
            $state['page'] = 1;
        } elseif ($action === 'remove_search') {
            unset($state['search']);
            $state['page'] = 1;
        } elseif ($action === 'remove_filter') {
            $filterKey = (string) $request->input('filter_key', '');
            if ($filterKey !== '' && isset($state['filters'][$filterKey])) {
                unset($state['filters'][$filterKey]);
            }
            $state['page'] = 1;
        } elseif ($action === 'sort') {
            $sort = trim((string) $request->input('sort', ''));
            if ($sort === '' || $sort === 'none') {
                $state['sort'] = '';
                unset($state['dir']);
            } else {
                $state['sort'] = $sort;
                $dir = strtolower((string) $request->input('dir', 'desc'));
                $state['dir'] = in_array($dir, ['asc', 'desc'], true) ? $dir : 'desc';
            }
            $state['page'] = 1;
        } elseif ($action === 'per_page') {
            $state['per_page'] = max(1, (int) $request->input('per_page', 15));
            $state['page'] = 1;
        } elseif ($action === 'page') {
            $state['page'] = max(1, (int) $request->input('page', 1));
        } else {
            // Default: 'apply' search + filters (and optional per_page)
            $search = trim((string) $request->input('search', ''));
            if ($search !== '') {
                $state['search'] = $search;
            } else {
                unset($state['search']);
            }

            $rawFilters = $request->input('filters', []);
            if (is_array($rawFilters)) {
                $cleanFilters = [];
                foreach ($rawFilters as $k => $v) {
                    if ($v !== null && trim((string) $v) !== '') {
                        $cleanFilters[(string) $k] = is_string($v) ? trim($v) : $v;
                    }
                }
                $state['filters'] = $cleanFilters;
            }

            if ($request->filled('per_page')) {
                $state['per_page'] = max(1, (int) $request->input('per_page'));
            }

            $state['page'] = 1;
        }

        $request->session()->put($sessionKey, $state);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return redirect()->back();
    }
}
