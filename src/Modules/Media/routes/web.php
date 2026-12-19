<?php

use Gamino\Panel\Modules\Media\Http\Controllers\MediaController;
use Gamino\Panel\Modules\Media\Http\Controllers\MediaDeliveryController;
use Gamino\Panel\Modules\Media\Http\Controllers\MediaFolderController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::middleware(Panel::middleware())->group(function (): void {
    /*
    |--------------------------------------------------------------------------
    | Indirect & Time-Limited Signed Delivery Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('media')->group(function (): void {
        Route::get('signed/{uuid}', [MediaDeliveryController::class, 'signed'])
            ->middleware('signed')
            ->name('media.signed');

        Route::get('{uuid}/download/{variant?}', [MediaDeliveryController::class, 'download'])
            ->whereUuid('uuid')
            ->name('media.download');

        Route::get('{uuid}/{variant?}', [MediaDeliveryController::class, 'show'])
            ->whereUuid('uuid')
            ->name('media.show');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin File Manager Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix(trim(Panel::prefix().'/media', '/'))->middleware('auth')->group(function (): void {
        Route::get('/', [MediaController::class, 'index'])->name('media.index');
        Route::post('/upload', [MediaController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('media.upload');
        Route::put('/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::post('/{media}/resize', [MediaController::class, 'resize'])->name('media.resize');
        Route::post('/{media}/temporary-link', [MediaController::class, 'temporaryLink'])->name('media.temporary-link');
        Route::delete('/{media}', [MediaController::class, 'destroy'])->name('media.destroy');

        Route::post('/folders', [MediaFolderController::class, 'store'])->name('media.folders.store');
        Route::delete('/folders/{folder}', [MediaFolderController::class, 'destroy'])->name('media.folders.destroy');
    });
});
