<?php

namespace Gamino\Panel\Modules\Core\Navigation;

use Illuminate\Contracts\Auth\Authenticatable;

class MenuRegistry
{
    /** @var array<string, array{label: string, order: int}> */
    private array $sections = [];

    /** @var array<string, MenuItem> */
    private array $items = [];

    /** @var array<string, array<int, MenuItem>> */
    private array $pendingChildren = [];

    public function __construct()
    {
        $this->registerSection('main', 'core::common.nav_section_main', 10);
    }

    public function registerSection(string $key, string $label, int $order = 100): self
    {
        $this->sections[$key] = [
            'label' => $label,
            'order' => $order,
        ];

        return $this;
    }

    public function add(MenuItem $item): self
    {
        if (isset($this->pendingChildren[$item->id])) {
            $item->children = [...$item->children, ...$this->pendingChildren[$item->id]];
            unset($this->pendingChildren[$item->id]);
        }

        $this->items[$item->id] = $item;

        return $this;
    }

    public function addChild(string $parentId, MenuItem $child): self
    {
        if (isset($this->items[$parentId])) {
            $this->items[$parentId]->children[] = $child;
        } else {
            $this->pendingChildren[$parentId][] = $child;
        }

        return $this;
    }

    /**
     * Build the resolved, permission-filtered, sorted menu tree grouped by section.
     *
     * @return array<int, array{key: string, label: string, items: array<int, array<string, mixed>>}>
     */
    public function tree(?Authenticatable $user = null): array
    {
        $resolvedUser = $user ?? auth()->user();
        $grouped = [];

        foreach ($this->items as $item) {
            $resolved = $this->resolveItem($item, $resolvedUser, 1);
            if ($resolved === null) {
                continue;
            }

            $grouped[$item->section][] = $resolved;
        }

        $sections = $this->sections;
        uasort($sections, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        $result = [];
        foreach ($sections as $key => $meta) {
            if (empty($grouped[$key])) {
                continue;
            }

            $sectionItems = $grouped[$key];
            usort($sectionItems, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

            $result[] = [
                'key' => $key,
                'label' => __($meta['label']),
                'items' => $sectionItems,
            ];
        }

        return $result;
    }

    /**
     * Find the active breadcrumb trail automatically from the registered menu tree.
     *
     * @return array<int, array{label: string, url: ?string}>
     */
    public function activeTrail(?Authenticatable $user = null): array
    {
        foreach ($this->tree($user) as $section) {
            $trail = $this->findTrailInItems($section['items']);
            if ($trail !== []) {
                return $trail;
            }
        }

        return [];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resolveItem(MenuItem $item, ?Authenticatable $user, int $depth): ?array
    {
        if (! $item->isVisibleFor($user)) {
            return null;
        }

        $resolvedChildren = [];

        if ($depth < 3 && $item->children !== []) {
            foreach ($item->children as $child) {
                $resolvedChild = $this->resolveItem($child, $user, $depth + 1);
                if ($resolvedChild !== null) {
                    $resolvedChildren[] = $resolvedChild;
                }
            }

            usort($resolvedChildren, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

            // If this is a parent container without its own link and all children are hidden, hide parent too
            if ($resolvedChildren === [] && $item->route === null && $item->url === null) {
                return null;
            }
        }

        return $item->toArray($resolvedChildren);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array{label: string, url: ?string}>
     */
    private function findTrailInItems(array $items): array
    {
        foreach ($items as $item) {
            if (! ($item['active'] ?? false)) {
                continue;
            }

            $entry = [
                'label' => (string) $item['label'],
                'url' => ($item['url'] ?? '#') !== '#' ? (string) $item['url'] : null,
            ];

            if (! empty($item['children'])) {
                $childTrail = $this->findTrailInItems($item['children']);
                if ($childTrail !== []) {
                    return [$entry, ...$childTrail];
                }
            }

            return [$entry];
        }

        return [];
    }
}
