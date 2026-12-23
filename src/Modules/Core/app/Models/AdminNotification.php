<?php

namespace Gamino\Panel\Modules\Core\Models;

use Illuminate\Database\Eloquent\Builder;

class AdminNotification extends BaseModel
{
    protected $table = 'admin_notifications';

    protected $fillable = [
        'user_id',
        'type',
        'icon',
        'title',
        'body',
        'url',
        'permission',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }
}
