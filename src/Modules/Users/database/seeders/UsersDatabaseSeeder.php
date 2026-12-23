<?php

namespace Gamino\Panel\Modules\Users\Database\Seeders;

use Gamino\Panel\Support\Panel;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UsersDatabaseSeeder extends Seeder
{
    /**
     * Default permissions for Users & Roles management.
     *
     * @var array<int, string>
     */
    public const array DEFAULT_PERMISSIONS = [
        'users.view',
        'users.create',
        'users.update',
        'users.delete',
        'roles.view',
        'roles.create',
        'roles.update',
        'roles.delete',
        'media.view',
        'media.create',
        'media.update',
        'media.delete',
        'menus.view',
        'menus.create',
        'menus.update',
        'menus.delete',
        'settings.manage',
        'activity_logs.view',
        'activity_logs.delete',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::DEFAULT_PERMISSIONS as $permission) {
            Permission::query()->firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::query()->firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $superAdmin->syncPermissions(self::DEFAULT_PERMISSIONS);

        $admin = Role::query()->firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(['users.view', 'users.create', 'users.update', 'roles.view']);

        Role::query()->firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        // Ensure the primary admin user has the super-admin role
        $userModel = Panel::userModel();
        $firstUser = $userModel::query()->orderBy('id')->first();
        if ($firstUser !== null && ! $firstUser->hasRole('super-admin')) {
            $firstUser->assignRole($superAdmin);
        }
    }
}
