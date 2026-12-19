<?php

use Gamino\Panel\Modules\Menus\Http\Controllers\MenusController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('v1')->group(function () {
    Route::apiResource('menuses', MenusController::class)->names('menus');
});
