<?php

namespace Gamino\Panel\Modules\Settings\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;

class Setting extends BaseModel
{
    protected $table = 'settings';

    protected $fillable = [
        'group',
        'key',
        'value',
        'type',
        'is_translatable',
    ];

    protected function casts(): array
    {
        return [
            'is_translatable' => 'boolean',
        ];
    }
}
