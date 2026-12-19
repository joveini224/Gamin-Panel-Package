<?php

namespace Gamino\Panel\Modules\Media\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Support\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MediaFolder extends BaseModel
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'parent_id',
        'name',
        'slug',
        'created_by',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Panel::userModel(), 'created_by');
    }
}
