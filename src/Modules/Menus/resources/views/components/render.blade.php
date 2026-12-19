@props([
    'slug' => null,
    'location' => null,
    'listClass' => 'menu-nav',
    'submenuClass' => 'menu-subnav',
    'itemClass' => 'menu-item',
    'linkClass' => 'menu-link',
    'activeClass' => 'is-active',
])

@php
  /** @var \Gamino\Panel\Modules\Menus\Services\MenuService $menuService */
  $menuService = app(\Gamino\Panel\Modules\Menus\Services\MenuService::class);
  $items = collect();

  if (filled($slug)) {
      $items = $menuService->getTreeBySlug((string) $slug, true);
  } elseif (filled($location)) {
      $items = $menuService->getTreeByLocation((string) $location, true);
  }
@endphp

@if ($items->isNotEmpty())
  <nav {{ $attributes->merge(['aria-label' => $slug ?: $location ?: 'navigation']) }}>
    <x-menus::render-items
      :items="$items"
      :list-class="$listClass"
      :submenu-class="$submenuClass"
      :item-class="$itemClass"
      :link-class="$linkClass"
      :active-class="$activeClass"
    />
  </nav>
@endif
