<?php

namespace Gamino\Panel\Modules\Core\Models;

use Gamino\Panel\Support\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends BaseModel
{
    public $timestamps = false;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'properties',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(Panel::userModel(), 'user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Record an arbitrary admin activity entry.
     *
     * @param  array<string, mixed>  $properties
     */
    public static function record(
        string $action,
        ?Model $subject = null,
        ?string $label = null,
        array $properties = [],
    ): ?self {
        try {
            $request = app()->bound('request') ? request() : null;

            return self::query()->create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject !== null ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'subject_label' => $label ?? self::resolveSubjectLabel($subject),
                'properties' => $properties !== [] ? $properties : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request !== null ? mb_substr((string) $request->userAgent(), 0, 255) : null,
                'created_at' => now(),
            ]);
        } catch (\Throwable) {
            return null;
        }
    }

    protected static function resolveSubjectLabel(?Model $subject): ?string
    {
        if ($subject === null) {
            return null;
        }

        foreach (['title', 'name', 'email', 'slug'] as $attr) {
            $value = $subject->getAttribute($attr);
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 255);
            }
        }

        return class_basename($subject).' #'.$subject->getKey();
    }
}
