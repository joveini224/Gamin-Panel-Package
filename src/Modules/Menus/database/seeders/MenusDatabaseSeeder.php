<?php

namespace Gamino\Panel\Modules\Menus\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class MenusDatabaseSeeder extends Seeder
{
    /**
     * Default permissions for Menu Management.
     *
     * @var array<int, string>
     */
    public const array DEFAULT_PERMISSIONS = [
        'menus.view',
        'menus.create',
        'menus.update',
        'menus.delete',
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

        $superAdmin = Role::query()->where('name', 'super-admin')->first();
        if ($superAdmin !== null) {
            $superAdmin->givePermissionTo(self::DEFAULT_PERMISSIONS);
        }
    }
}
