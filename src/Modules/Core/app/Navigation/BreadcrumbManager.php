<?php

namespace Gamino\Panel\Modules\Core\Navigation;

use Illuminate\Support\Facades\Route;

class BreadcrumbManager
{
    /** @var array<int, array{label: string, url: ?string}> */
    private array $customItems = [];

    private bool $replaced = false;

    public function __construct(
        private readonly MenuRegistry $menuRegistry,
    ) {}

    public function push(string $label, ?string $url = null): self
    {
        $this->customItems[] = [
            'label' => $label,
            'url' => $url,
        ];

        return $this;
    }

    /**
     * Replace the automatic breadcrumb trail entirely with custom items.
     *
     * @param  array<int, array{label: string, url?: ?string}>  $items
     */
    public function set(array $items): self
    {
        $this->replaced = true;
        $this->customItems = array_map(
            static fn (array $item): array => [
                'label' => (string) $item['label'],
                'url' => $item['url'] ?? null,
            ],
            $items,
        );

        return $this;
    }

    public function reset(): self
    {
        $this->customItems = [];
        $this->replaced = false;

        return $this;
    }

    /**
     * Resolve the final breadcrumb list (auto home + active menu trail + pushed items).
     *
     * @param  array<int, array{label: string, url?: ?string}>|null  $override
     * @return array<int, array{label: string, url: ?string}>
     */
    public function resolve(?array $override = null): array
    {
        if ($override !== null) {
            return array_map(
                static fn (array $item): array => [
                    'label' => (string) $item['label'],
                    'url' => $item['url'] ?? null,
                ],
                $override,
            );
        }

        if ($this->replaced) {
            return $this->customItems;
        }

        $trail = [];

        if (Route::has('dashboard.index')) {
            $trail[] = [
                'label' => __('core::common.nav_dashboard'),
                'url' => route('dashboard.index'),
            ];
        }

        foreach ($this->menuRegistry->activeTrail() as $item) {
            // Avoid duplicating Dashboard as both home and first active item
            if ($trail !== [] && $item['url'] !== null && $item['url'] === $trail[0]['url']) {
                continue;
            }
            $trail[] = $item;
        }

        foreach ($this->customItems as $item) {
            $trail[] = $item;
        }

        // Last breadcrumb item is current page (no link)
        if ($trail !== []) {
            $lastIdx = count($trail) - 1;
            $trail[$lastIdx]['url'] = null;
        }

        return $trail;
    }
}
