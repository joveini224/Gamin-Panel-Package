<?php

namespace Gamino\Panel\Modules\Menus\Services;

use Gamino\Panel\Modules\Menus\Models\Menu;
use Gamino\Panel\Modules\Menus\Models\MenuItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MenuService
{
    /**
     * Fetch a menu and its nested active tree by unique slug (cached for frontend use).
     *
     * @return Collection<int, MenuItem>
     */
    public function getTreeBySlug(string $slug, bool $onlyActive = true): Collection
    {
        $cacheKey = $this->slugCacheKey($slug, $onlyActive);
        $ttl = (int) config('menus.cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($slug, $onlyActive): Collection {
            $query = Menu::query()->where('slug', $slug)->with('items');
            if ($onlyActive) {
                $query->where('is_active', true);
            }

            $menu = $query->first();

            return $menu ? $menu->buildTree($onlyActive) : collect();
        });
    }

    /**
     * Fetch the first active menu assigned to a semantic location (e.g. header, footer).
     *
     * @return Collection<int, MenuItem>
     */
    public function getTreeByLocation(string $location, bool $onlyActive = true): Collection
    {
        $cacheKey = $this->locationCacheKey($location, $onlyActive);
        $ttl = (int) config('menus.cache_ttl', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($location, $onlyActive): Collection {
            $query = Menu::query()->where('location', $location)->with('items')->orderBy('id');
            if ($onlyActive) {
                $query->where('is_active', true);
            }

            $menu = $query->first();

            return $menu ? $menu->buildTree($onlyActive) : collect();
        });
    }

    /**
     * Persist flat reordered tree payload [{id, parent_id, sort_order}] for a menu.
     *
     * @param  array<int, array{id: int|string, parent_id: int|string|null, sort_order: int}>  $flatItems
     */
    public function syncTree(Menu $menu, array $flatItems): void
    {
        $existingIds = $menu->items()->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
        $existingLookup = array_flip($existingIds);

        $parentMap = [];
        $normalized = [];

        foreach ($flatItems as $row) {
            $id = (int) $row['id'];
            if (! isset($existingLookup[$id])) {
                continue;
            }

            $rawParent = $row['parent_id'] ?? null;
            $parentId = ($rawParent === null || $rawParent === '') ? null : (int) $rawParent;

            if ($parentId !== null && ($parentId === $id || ! isset($existingLookup[$parentId]))) {
                $parentId = null;
            }

            $parentMap[$id] = $parentId;
            $normalized[] = [
                'id' => $id,
                'parent_id' => $parentId,
                'sort_order' => max(0, (int) $row['sort_order']),
            ];
        }

        $this->assertNoCycles($parentMap);

        DB::transaction(function () use ($menu, $normalized): void {
            foreach ($normalized as $row) {
                MenuItem::query()
                    ->where('menu_id', $menu->getKey())
                    ->where('id', $row['id'])
                    ->update([
                        'parent_id' => $row['parent_id'],
                        'sort_order' => $row['sort_order'],
                    ]);
            }
        });

        $this->clearCache($menu);
    }

    /**
     * Clear cached frontend trees for a menu (including previous slug/location if renamed).
     */
    public function clearCache(Menu $menu, ?string $previousSlug = null, ?string $previousLocation = null): void
    {
        $slugs = array_filter(array_unique([$menu->slug, $previousSlug]));
        foreach ($slugs as $slug) {
            Cache::forget($this->slugCacheKey($slug, true));
            Cache::forget($this->slugCacheKey($slug, false));
        }

        $locations = array_filter(array_unique([$menu->location, $previousLocation]));
        foreach ($locations as $location) {
            Cache::forget($this->locationCacheKey($location, true));
            Cache::forget($this->locationCacheKey($location, false));
        }
    }

    /**
     * @param  array<int, int|null>  $parentMap
     */
    private function assertNoCycles(array $parentMap): void
    {
        foreach (array_keys($parentMap) as $startId) {
            $visited = [$startId => true];
            $current = $parentMap[$startId];

            while ($current !== null) {
                if (isset($visited[$current])) {
                    throw new InvalidArgumentException('Circular menu item nesting detected.');
                }

                $visited[$current] = true;
                $current = $parentMap[$current] ?? null;
            }
        }
    }

    private function slugCacheKey(string $slug, bool $onlyActive): string
    {
        return sprintf('menus.tree.slug.%s.%d', $slug, $onlyActive ? 1 : 0);
    }

    private function locationCacheKey(string $location, bool $onlyActive): string
    {
        return sprintf('menus.tree.location.%s.%d', $location, $onlyActive ? 1 : 0);
    }
}
