<?php

use Gamino\Panel\Modules\Users\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('users', UsersController::class)->names('users');
});
