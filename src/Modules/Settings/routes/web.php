<?php

use Gamino\Panel\Modules\Settings\Http\Controllers\SettingsController;
use Gamino\Panel\Modules\Settings\Http\Controllers\ThemesController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware([...Panel::middleware(), 'auth'])->prefix(Panel::prefix())->group(function (): void {
    Route::get('/settings/general/{tab?}', [SettingsController::class, 'index'])
        ->name('settings.general');

    Route::put('/settings/general/{tab}', [SettingsController::class, 'update'])
        ->name('settings.general.update');

    Route::get('/settings/themes', [ThemesController::class, 'index'])
        ->name('settings.themes');

    Route::post('/settings/themes/{theme}/activate', [ThemesController::class, 'activate'])
        ->name('settings.themes.activate');
});
