<?php

use Gamino\Panel\Modules\Users\Http\Controllers\RolesController;
use Gamino\Panel\Modules\Users\Http\Controllers\UsersController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware([...Panel::middleware(), 'auth'])->prefix(Panel::prefix())->group(function (): void {
    Route::delete('/users/bulk-destroy', [UsersController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::get('/users/{user}/permissions', [UsersController::class, 'permissions'])->name('users.permissions');
    Route::put('/users/{user}/permissions', [UsersController::class, 'updatePermissions'])->name('users.permissions.update');
    Route::resource('users', UsersController::class)->names('users');

    Route::delete('/roles/bulk-destroy', [RolesController::class, 'bulkDestroy'])->name('roles.bulk-destroy');
    Route::get('/roles/{role}/permissions', [RolesController::class, 'permissions'])->name('roles.permissions');
    Route::put('/roles/{role}/permissions', [RolesController::class, 'updatePermissions'])->name('roles.permissions.update');
    Route::resource('roles', RolesController::class)->names('roles');
});
