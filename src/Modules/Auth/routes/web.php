<?php

use Gamino\Panel\Modules\Auth\Http\Controllers\LoginController;
use Gamino\Panel\Modules\Auth\Http\Controllers\ProfileController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware(Panel::middleware())->prefix(Panel::prefix())->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
        Route::post('login', [LoginController::class, 'login'])->name('auth.login.submit');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('profile', [ProfileController::class, 'edit'])->name('auth.profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->name('auth.profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('auth.profile.password.update');
        Route::post('logout', [LoginController::class, 'logout'])->name('auth.logout');
    });
});
