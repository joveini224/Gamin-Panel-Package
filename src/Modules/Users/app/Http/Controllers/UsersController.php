<?php

namespace Gamino\Panel\Modules\Users\Http\Controllers;

use Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager;
use Gamino\Panel\Modules\Users\DataTables\UsersTable;
use Gamino\Panel\Modules\Users\Http\Requests\StoreUserRequest;
use Gamino\Panel\Modules\Users\Http\Requests\UpdateUserPermissionsRequest;
use Gamino\Panel\Modules\Users\Http\Requests\UpdateUserRequest;
use Gamino\Panel\Modules\Users\Support\UserTabs;
use Gamino\Panel\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsersController extends Controller
{
    public function index(Request $request, UsersTable $table): View|StreamedResponse|Response
    {
        if ($export = $table->handleExportIfRequested($request)) {
            return $export;
        }

        return view('users::users.index', [
            'table' => $table,
        ]);
    }

    public function create(BreadcrumbManager $breadcrumbs): View
    {
        $breadcrumbs->push(__('users::users.create_title'));

        return view('users::users.create', [
            'roles' => Role::query()->orderBy('name')->pluck('name')->all(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $userModel = Panel::userModel();

        $user = $userModel::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        if ($request->boolean('email_verified')) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        if (! empty($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        }

        if (! empty($validated['avatar_media_id'])) {
            $user->syncMedia((int) $validated['avatar_media_id'], 'avatar');
        }

        return redirect()
            ->route('users.index')
            ->with('success', __('users::users.messages.created'));
    }

    public function show(Model $user, BreadcrumbManager $breadcrumbs): View
    {
        $user->load(['roles', 'permissions', 'media']);
        $breadcrumbs->push($user->name);

        return view('users::users.show', [
            'user' => $user,
            'tabs' => UserTabs::for($user),
            'avatarUrl' => $user->avatarUrl('thumb'),
            'roleNames' => $user->roles->pluck('name')->all(),
            'permissionNames' => $user->getAllPermissions()->pluck('name')->all(),
        ]);
    }

    public function edit(Model $user, BreadcrumbManager $breadcrumbs): View
    {
        $user->load(['roles', 'media']);
        $breadcrumbs->push($user->name, route('users.show', $user));
        $breadcrumbs->push(__('users::users.edit_title'));

        $avatarMedia = $user->getFirstMedia('avatar');

        return view('users::users.edit', [
            'user' => $user,
            'tabs' => UserTabs::for($user),
            'roles' => Role::query()->orderBy('name')->pluck('name')->all(),
            'selectedRoles' => $user->roles->pluck('name')->all(),
            'avatarMediaId' => $avatarMedia?->getKey(),
            'avatarUrl' => $user->avatarUrl('thumb'),
            'avatarName' => $avatarMedia?->original_name,
        ]);
    }

    public function update(UpdateUserRequest $request, Model $user): RedirectResponse
    {
        $validated = $request->validated();

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);
        $user->forceFill([
            'email_verified_at' => $request->boolean('email_verified')
                ? ($user->email_verified_at ?? now())
                : null,
        ])->save();
        $user->syncRoles($validated['roles'] ?? []);

        if ($request->filled('avatar_media_id')) {
            $user->syncMedia((int) $validated['avatar_media_id'], 'avatar');
        } else {
            $user->detachMedia(null, 'avatar');
        }

        return redirect()
            ->route('users.index')
            ->with('success', __('users::users.messages.updated'));
    }

    public function permissions(Model $user, BreadcrumbManager $breadcrumbs): View
    {
        $user->load(['roles.permissions', 'permissions']);
        $breadcrumbs->push($user->name, route('users.show', $user));
        $breadcrumbs->push(__('users::users.tabs.permissions'));

        $allPermissions = Permission::query()->orderBy('name')->pluck('name')->all();
        $permissionGroups = [];
        foreach ($allPermissions as $permName) {
            $group = str_contains($permName, '.') ? explode('.', $permName, 2)[0] : 'general';
            $permissionGroups[$group][] = $permName;
        }

        return view('users::users.permissions', [
            'user' => $user,
            'tabs' => UserTabs::for($user),
            'permissionGroups' => $permissionGroups,
            'effectivePermissions' => $user->getAllPermissions()->pluck('name')->all(),
        ]);
    }

    public function updatePermissions(UpdateUserPermissionsRequest $request, Model $user): RedirectResponse
    {
        $validated = $request->validated();
        $submitted = $validated['permissions'] ?? [];
        $rolePermissions = $user->getPermissionsViaRoles()->pluck('name')->all();

        $user->syncPermissions(array_values(array_diff($submitted, $rolePermissions)));

        return redirect()
            ->route('users.permissions', $user)
            ->with('success', __('users::users.messages.permissions_updated'));
    }

    public function destroy(Request $request, Model $user): RedirectResponse
    {
        if ($user->getKey() === $request->user()?->getKey()) {
            return back()->with('error', __('users::users.messages.cannot_delete_self'));
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', __('users::users.messages.deleted'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $userModel = Panel::userModel();

        $ids = collect($request->encodedIds('ids', $userModel))
            ->filter(static fn (int $id): bool => $id > 0 && $id !== (int) $request->user()?->getKey())
            ->values()
            ->all();

        $deleted = $ids !== [] ? $userModel::query()->whereIn('id', $ids)->delete() : 0;

        return redirect()
            ->route('users.index')
            ->with('success', __('users::users.messages.bulk_deleted', ['count' => $deleted]));
    }
}
