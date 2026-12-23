<?php

namespace Gamino\Panel\Modules\Core\Models;

use Gamino\Panel\Modules\Core\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoMeta extends BaseModel
{
    use HasTranslations;

    protected $table = 'seo_metas';

    /** @var array<int, string> */
    protected array $translatable = [
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    protected $fillable = [
        'seoable_type',
        'seoable_id',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'robots',
        'og_image_id',
        'schema_json',
    ];

    protected function casts(): array
    {
        return [
            'meta_title' => 'array',
            'meta_description' => 'array',
            'meta_keywords' => 'array',
            'schema_json' => 'array',
        ];
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
