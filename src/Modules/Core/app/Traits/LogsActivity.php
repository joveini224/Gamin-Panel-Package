<?php

namespace Gamino\Panel\Modules\Core\Traits;

use Gamino\Panel\Modules\Core\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    public static function bootLogsActivity(): void
    {
        static::created(static function (Model $model): void {
            ActivityLog::record('created', $model, null, [
                'attributes' => self::filterActivityAttributes($model->getAttributes()),
            ]);
        });

        static::updated(static function (Model $model): void {
            $changes = self::filterActivityAttributes($model->getChanges());
            if ($changes === []) {
                return;
            }

            $old = [];
            foreach (array_keys($changes) as $key) {
                $old[$key] = $model->getOriginal($key);
            }

            ActivityLog::record('updated', $model, null, [
                'old' => $old,
                'new' => $changes,
            ]);
        });

        static::deleted(static function (Model $model): void {
            ActivityLog::record('deleted', $model, null, [
                'attributes' => self::filterActivityAttributes($model->getAttributes()),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected static function filterActivityAttributes(array $attributes): array
    {
        $ignored = ['password', 'remember_token', 'updated_at', 'created_at'];

        return array_diff_key($attributes, array_flip($ignored));
    }
}
