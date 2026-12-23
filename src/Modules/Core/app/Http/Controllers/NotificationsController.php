<?php

namespace Gamino\Panel\Modules\Core\Http\Controllers;

use Gamino\Panel\Modules\Core\Models\AdminNotification;
use Gamino\Panel\Modules\Core\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;

class NotificationsController extends Controller
{
    public function read(AdminNotification $notification): RedirectResponse
    {
        $notification->markAsRead();

        if ($notification->url) {
            return redirect()->to($notification->url);
        }

        return back();
    }

    public function readAll(NotificationService $service): RedirectResponse
    {
        $service->markAllAsRead(auth()->user());

        return back()->with('success', __('core::common.notifications_marked_read'));
    }
}
