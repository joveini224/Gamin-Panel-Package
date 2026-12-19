<?php

namespace Gamino\Panel\Modules\Users\Http\Controllers;

use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Gamino\Panel\Modules\Users\DataTables\RolesTable;
use Gamino\Panel\Modules\Users\Http\Requests\StoreRoleRequest;
use Gamino\Panel\Modules\Users\Http\Requests\UpdateRolePermissionsRequest;
use Gamino\Panel\Modules\Users\Http\Requests\UpdateRoleRequest;
use Gamino\Panel\Modules\Users\Support\RoleTabs;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RolesController extends Controller
{
    public function index(Request $request, RolesTable $table): View|StreamedResponse|Response
    {
        if ($export = $table->handleExportIfRequested($request)) {
            return $export;
        }

        return view('users::roles.index', [
            'table' => $table,
        ]);
    }

    public function create(BreadcrumbManager $breadcrumbs): View
    {
        $breadcrumbs->push(__('users::roles.create_title'));

        return view('users::roles.create', [
            'permissionGroups' => $this->groupedPermissions(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $role = Role::query()->create([
            'name' => $validated['name'],
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('roles.index')
            ->with('success', __('users::roles.messages.created'));
    }

    public function show(Role $role, BreadcrumbManager $breadcrumbs): View
    {
        $role->loadCount('users');
        $role->load('permissions');
        $breadcrumbs->push($role->name);

        return view('users::roles.show', [
            'role' => $role,
            'tabs' => RoleTabs::for($role),
            'permissionNames' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function edit(Role $role, BreadcrumbManager $breadcrumbs): View
    {
        $role->load('permissions');
        $breadcrumbs->push($role->name, route('roles.show', $role));
        $breadcrumbs->push(__('users::roles.edit_title'));

        return view('users::roles.edit', [
            'role' => $role,
            'tabs' => RoleTabs::for($role),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();

        $role->update([
            'name' => $role->name === 'super-admin' ? 'super-admin' : $validated['name'],
        ]);

        if ($request->has('permissions')) {
            $role->syncPermissions($validated['permissions'] ?? []);
        }

        return redirect()
            ->route('roles.edit', $role)
            ->with('success', __('users::roles.messages.updated'));
    }

    public function permissions(Role $role, BreadcrumbManager $breadcrumbs): View
    {
        $role->load('permissions');
        $breadcrumbs->push($role->name, route('roles.show', $role));
        $breadcrumbs->push(__('users::roles.tabs.permissions'));

        return view('users::roles.permissions', [
            'role' => $role,
            'tabs' => RoleTabs::for($role),
            'permissionGroups' => $this->groupedPermissions(),
            'selectedPermissions' => $role->permissions->pluck('name')->all(),
        ]);
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        $validated = $request->validated();
        $role->syncPermissions($validated['permissions'] ?? []);

        return redirect()
            ->route('roles.permissions', $role)
            ->with('success', __('users::roles.messages.permissions_updated'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->name === 'super-admin') {
            return back()->with('error', __('users::roles.messages.cannot_delete_protected'));
        }

        $role->delete();

        return redirect()
            ->route('roles.index')
            ->with('success', __('users::roles.messages.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $ids = collect((array) $request->input('ids', []))
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        $deleted = $ids !== []
            ? Role::query()->whereIn('id', $ids)->where('name', '!=', 'super-admin')->delete()
            : 0;

        return redirect()
            ->route('roles.index')
            ->with('success', __('users::roles.messages.bulk_deleted', ['count' => $deleted]));
    }

    /**
     * Group permissions by prefix (e.g. `users.view` -> `users`).
     *
     * @return array<string, array<int, string>>
     */
    private function groupedPermissions(): array
    {
        $groups = [];

        foreach (Permission::query()->orderBy('name')->pluck('name') as $name) {
            $prefix = str_contains($name, '.') ? explode('.', $name, 2)[0] : 'general';
            $groups[$prefix][] = $name;
        }

        return $groups;
    }
}
