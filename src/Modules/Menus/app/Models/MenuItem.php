<?php

namespace Gamino\Panel\Modules\Menus\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Modules\Menus\Database\Factories\MenuItemFactory;
use Gamino\Panel\Modules\Menus\Enums\MenuItemType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;

class MenuItem extends BaseModel
{
    /** @use HasFactory<MenuItemFactory> */
    use HasFactory;

    protected $fillable = [
        'menu_id',
        'parent_id',
        'type',
        'title',
        'url',
        'target',
        'icon',
        'css_class',
        'linkable_type',
        'linkable_id',
        'meta',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MenuItemType::class,
            'meta' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): MenuItemFactory
    {
        return MenuItemFactory::new();
    }

    /**
     * @return BelongsTo<Menu, $this>
     */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    /**
     * @return BelongsTo<MenuItem, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * Optional polymorphic link target for future dynamic data sources (pages, categories, etc.).
     *
     * @return MorphTo<Model, $this>
     */
    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Resolve the final href for frontend rendering.
     */
    public function resolvedUrl(): string
    {
        if (filled($this->url)) {
            return (string) $this->url;
        }

        return '#';
    }

    /**
     * Convert this item (and its loaded children) into the normalized structure
     * expected by <x-core::ui.nested-tree>.
     *
     * @return array<string, mixed>
     */
    public function toTreeArray(): array
    {
        $type = $this->type instanceof MenuItemType ? $this->type : MenuItemType::Link;

        /** @var Collection<int, MenuItem> $children */
        $children = $this->relationLoaded('children') ? $this->children : collect();

        return [
            'id' => $this->getKey(),
            'menu_id' => $this->menu_id,
            'parent_id' => $this->parent_id,
            'type' => $type->value,
            'title' => $this->title,
            'subtitle' => $this->resolvedUrl(),
            'url' => $this->url,
            'target' => $this->target ?: '_self',
            'icon' => $this->icon,
            'css_class' => $this->css_class,
            'badge' => $type->label(),
            'badge_variant' => $type->badgeVariant(),
            'sort_order' => $this->sort_order,
            'is_active' => $this->is_active,
            'children' => $children->map(fn (self $child): array => $child->toTreeArray())->values()->all(),
        ];
    }
}
