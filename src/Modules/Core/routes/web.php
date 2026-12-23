<?php

use Gamino\Panel\Modules\Core\Http\Controllers\ActivityLogsController;
use Gamino\Panel\Modules\Core\Http\Controllers\DataTableStateController;
use Gamino\Panel\Modules\Core\Http\Controllers\DocsController;
use Gamino\Panel\Modules\Core\Http\Controllers\LocaleController;
use Gamino\Panel\Modules\Core\Http\Controllers\NotificationsController;
use Gamino\Panel\Modules\Core\Http\Controllers\SeoController;
use Gamino\Panel\Support\Panel;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('core.seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('core.seo.robots');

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
        Route::get('/notifications/{notification}/read', [NotificationsController::class, 'read'])
            ->name('core.notifications.read');
        Route::post('/notifications/read-all', [NotificationsController::class, 'readAll'])
            ->name('core.notifications.read-all');

        Route::get('/activity-logs', [ActivityLogsController::class, 'index'])
            ->middleware('can:activity_logs.view')
            ->name('core.activity-logs.index');
        Route::get('/activity-logs/{activityLog}', [ActivityLogsController::class, 'show'])
            ->middleware('can:activity_logs.view')
            ->name('core.activity-logs.show');
        Route::delete('/activity-logs/bulk-destroy', [ActivityLogsController::class, 'bulkDestroy'])
            ->middleware('can:activity_logs.delete')
            ->name('core.activity-logs.bulk-destroy');
        Route::delete('/activity-logs/{activityLog}', [ActivityLogsController::class, 'destroy'])
            ->middleware('can:activity_logs.delete')
            ->name('core.activity-logs.destroy');
    });
});
