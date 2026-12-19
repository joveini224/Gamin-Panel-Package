<?php

namespace Gamino\Panel\Modules\Menus\Models;

use Gamino\Panel\Modules\Core\Models\BaseModel;
use Gamino\Panel\Modules\Menus\Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Menu extends BaseModel
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'location',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): MenuFactory
    {
        return MenuFactory::new();
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'menu_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function rootItems(): HasMany
    {
        return $this->items()->whereNull('parent_id');
    }

    /**
     * Build an in-memory nested tree from this menu's items without N+1 queries.
     *
     * @return Collection<int, MenuItem>
     */
    public function buildTree(bool $onlyActive = false): Collection
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->get();

        if ($onlyActive) {
            $items = $items->filter(fn (MenuItem $item): bool => $item->is_active)->values();
        }

        $grouped = $items->groupBy(fn (MenuItem $item): int => (int) ($item->parent_id ?? 0));

        $attachChildren = function (int $parentId) use (&$attachChildren, $grouped): Collection {
            /** @var Collection<int, MenuItem> $branch */
            $branch = $grouped->get($parentId, collect())->values();

            return $branch->map(function (MenuItem $item) use (&$attachChildren): MenuItem {
                $item->setRelation('children', $attachChildren((int) $item->getKey()));

                return $item;
            });
        };

        return $attachChildren(0);
    }

    public function locationLabel(): ?string
    {
        if (! filled($this->location)) {
            return null;
        }

        $key = config("menus.locations.{$this->location}");

        return is_string($key) ? __($key) : $this->location;
    }
}
