<?php

namespace Gamino\Panel\Modules\Core\Services;

use Gamino\Panel\Modules\Core\Mail\AdminAlertMail;
use Gamino\Panel\Modules\Core\Models\AdminNotification;
use Gamino\Panel\Modules\Settings\Services\SettingsService;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function notifyAdmins(
        string $title,
        ?string $body = null,
        ?string $url = null,
        string $type = 'info',
        string $icon = 'bi-bell',
        ?string $permission = null,
        bool $sendEmail = true,
        ?int $userId = null,
    ): AdminNotification {
        $notification = AdminNotification::query()->create([
            'user_id' => $userId,
            'type' => $type,
            'icon' => $icon,
            'title' => $title,
            'body' => $body,
            'url' => $url,
            'permission' => $permission,
        ]);

        if ($sendEmail) {
            $this->dispatchEmailAlert($title, $body, $url);
        }

        return $notification;
    }

    /**
     * @return Collection<int, AdminNotification>
     */
    public function recentForUser(?Authenticatable $user, int $limit = 8): Collection
    {
        if ($user === null) {
            return new Collection;
        }

        $items = AdminNotification::query()
            ->where(function ($q) use ($user): void {
                $q->whereNull('user_id')->orWhere('user_id', $user->getAuthIdentifier());
            })
            ->latest('id')
            ->limit($limit * 2)
            ->get();

        return $items
            ->filter(fn (AdminNotification $n): bool => $this->canSee($user, $n))
            ->take($limit)
            ->values();
    }

    public function unreadCountForUser(?Authenticatable $user): int
    {
        if ($user === null) {
            return 0;
        }

        $items = AdminNotification::query()
            ->unread()
            ->where(function ($q) use ($user): void {
                $q->whereNull('user_id')->orWhere('user_id', $user->getAuthIdentifier());
            })
            ->get(['id', 'permission']);

        return $items->filter(fn (AdminNotification $n): bool => $this->canSee($user, $n))->count();
    }

    public function markAllAsRead(?Authenticatable $user): int
    {
        if ($user === null) {
            return 0;
        }

        $ids = AdminNotification::query()
            ->unread()
            ->where(function ($q) use ($user): void {
                $q->whereNull('user_id')->orWhere('user_id', $user->getAuthIdentifier());
            })
            ->get(['id', 'permission'])
            ->filter(fn (AdminNotification $n): bool => $this->canSee($user, $n))
            ->pluck('id')
            ->all();

        if ($ids === []) {
            return 0;
        }

        return AdminNotification::query()->whereIn('id', $ids)->update(['read_at' => now()]);
    }

    protected function canSee(Authenticatable $user, AdminNotification $notification): bool
    {
        if ($notification->permission === null || $notification->permission === '') {
            return true;
        }

        return Gate::forUser($user)->allows($notification->permission);
    }

    protected function dispatchEmailAlert(string $title, ?string $body, ?string $url): void
    {
        try {
            if (! app()->bound(SettingsService::class)) {
                return;
            }

            $settings = app(SettingsService::class);
            $recipient = trim((string) ($settings->get('contact.notification_email') ?: $settings->get('contact.email') ?: ''));
            if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                return;
            }

            Mail::to($recipient)->send(new AdminAlertMail($title, $body, $url));
        } catch (\Throwable) {
            // Never fail user requests when mail transport is unavailable
        }
    }
}
