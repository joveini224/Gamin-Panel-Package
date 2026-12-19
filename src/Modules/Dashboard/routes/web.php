<?php

use Gamino\Panel\Modules\Dashboard\Http\Controllers\DashboardController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware([...Panel::middleware(), 'auth'])->prefix(Panel::prefix())->group(function (): void {
    Route::redirect('/', Panel::prefixedPath('dashboard'));
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
});
