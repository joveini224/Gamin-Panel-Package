@props([
    'items',
    'listClass' => 'menu-nav',
    'submenuClass' => 'menu-subnav',
    'itemClass' => 'menu-item',
    'linkClass' => 'menu-link',
    'activeClass' => 'is-active',
    'depth' => 0,
])

<ul class="{{ $depth === 0 ? $listClass : $submenuClass }}">
  @foreach ($items as $item)
    @php
      $href = $item->resolvedUrl();
      $children = $item->relationLoaded('children') ? $item->children : collect();
      $hasChildren = $children->isNotEmpty();
      $isActive = $href !== '#' && url()->current() === url($href);
    @endphp

    <li class="{{ trim($itemClass . ($hasChildren ? ' has-children' : '') . ($isActive ? ' ' . $activeClass : '') . ($item->css_class ? ' ' . $item->css_class : '')) }}">
      <a
        href="{{ $href }}"
        class="{{ trim($linkClass . ($isActive ? ' ' . $activeClass : '')) }}"
        @if ($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif
      >
        @if ($item->icon)
          <i class="bi {{ $item->icon }}"></i>
        @endif
        <span>{{ $item->title }}</span>
      </a>

      @if ($hasChildren)
        <x-menus::render-items
          :items="$children"
          :list-class="$listClass"
          :submenu-class="$submenuClass"
          :item-class="$itemClass"
          :link-class="$linkClass"
          :active-class="$activeClass"
          :depth="$depth + 1"
        />
      @endif
    </li>
  @endforeach
</ul>
