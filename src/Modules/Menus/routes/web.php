<?php

use Gamino\Panel\Modules\Menus\Http\Controllers\MenuItemsController;
use Gamino\Panel\Modules\Menus\Http\Controllers\MenusController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware([...Panel::middleware(), 'auth'])->prefix(Panel::prefix())->group(function (): void {
    Route::delete('/menus/bulk-destroy', [MenusController::class, 'bulkDestroy'])->name('menus.bulk-destroy');

    Route::get('/menus/{menu}/builder', [MenusController::class, 'builder'])->name('menus.builder');
    Route::post('/menus/{menu}/items', [MenuItemsController::class, 'store'])->name('menus.items.store');
    Route::put('/menus/{menu}/items/reorder', [MenuItemsController::class, 'reorder'])->name('menus.items.reorder');
    Route::put('/menus/{menu}/items/{item}', [MenuItemsController::class, 'update'])->name('menus.items.update');
    Route::delete('/menus/{menu}/items/{item}', [MenuItemsController::class, 'destroy'])->name('menus.items.destroy');

    Route::resource('menus', MenusController::class)
        ->except(['show'])
        ->names('menus');
});
