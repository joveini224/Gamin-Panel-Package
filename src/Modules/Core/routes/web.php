<?php

use Gamino\Panel\Modules\Core\Http\Controllers\DataTableStateController;
use Gamino\Panel\Modules\Core\Http\Controllers\DocsController;
use Gamino\Panel\Modules\Core\Http\Controllers\LocaleController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware(Panel::middleware())->group(function (): void {
    Route::match(['get', 'post'], '/locale/{locale}', [LocaleController::class, 'switch'])
        ->where('locale', '[a-zA-Z0-9_-]{2,10}')
        ->name('core.locale.switch');

    if ((bool) config('panel.docs.enabled', true)) {
        Route::get('/docs/{section?}', [DocsController::class, 'index'])
            ->where('section', '[a-z0-9-]+')
            ->name('core.docs');
    }

    Route::prefix(Panel::prefix())->middleware('auth')->group(function (): void {
        Route::post('/datatable/state', [DataTableStateController::class, 'update'])
            ->name('core.datatable.state');
    });
});
