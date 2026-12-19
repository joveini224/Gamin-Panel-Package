@php
  $authUser = auth()->user();
  $userName = $authUser?->name ?? __('core::common.default_user_name');
  $userAvatarUrl = $authUser?->avatarUrl('thumb');
  $menuSections = app(\Gamino\Panel\Modules\Core\Navigation\MenuRegistry::class)->tree($authUser);
@endphp

<aside class="admin-sidebar" data-component="sidebar">
  <!-- Brand Header -->
  <div class="sidebar-brand">
    <a href="{{ route('dashboard.index') }}" class="d-flex align-items-center gap-2 text-decoration-none">
      <span class="brand-logo-box"><i class="bi bi-layers-half"></i></span>
      <div class="brand-meta">
        <div class="brand-title">{{ __('core::common.brand_name') }}</div>
        <div class="brand-subtitle">{{ __('core::common.brand_subtitle') }}</div>
      </div>
    </a>
    <button type="button" class="btn-action d-lg-none" id="sidebarCloseMobileBtn" aria-label="{{ __('core::common.close') }}"><i class="bi bi-x-lg"></i></button>
  </div>

  <!-- Sidebar User -->
  <div class="sidebar-user-top">
    <div class="sidebar-user-card text-body">
      <x-core::ui.avatar :name="$userName" :src="$userAvatarUrl" size="md" tone="primary" status="online" />
      <div class="sidebar-user-meta flex-grow-1 overflow-hidden">
        <div class="fw-semibold small text-truncate">{{ $userName }}</div>
        <div class="text-muted text-truncate ltr-inline" style="font-size: 0.73rem;">{{ $authUser?->email }}</div>
      </div>
    </div>
  </div>

  <!-- Dynamic Multi-Level Sidebar Navigation (Up to 3 Levels) -->
  <div class="sidebar-nav-scroll">
    @foreach ($menuSections as $section)
      <div class="sidebar-section-label">{{ $section['label'] }}</div>
      <ul class="sidebar-nav">
        @foreach ($section['items'] as $item)
          @php
            $hasChildren = ! empty($item['children']);
            $collapseId = 'navCollapse_'.preg_replace('/[^a-zA-Z0-9_-]/', '_', $item['id']);
          @endphp
          <li>
            @if ($hasChildren)
              <button
                type="button"
                class="sidebar-link {{ $item['active'] ? 'active' : '' }}"
                data-bs-toggle="collapse"
                data-bs-target="#{{ $collapseId }}"
                aria-expanded="{{ $item['active'] ? 'true' : 'false' }}"
                aria-controls="{{ $collapseId }}"
              >
                @if ($item['icon'])
                  <span class="sidebar-icon"><i class="bi {{ $item['icon'] }}"></i></span>
                @endif
                <span class="sidebar-text">{{ $item['label'] }}</span>
                @if ($item['badge'] !== null)
                  <span class="badge bg-{{ $item['badge_variant'] }}-subtle text-{{ $item['badge_variant'] }}-emphasis rounded-pill" style="font-size: 0.68rem;">{{ $item['badge'] }}</span>
                @endif
                <i class="bi bi-chevron-down submenu-chevron"></i>
              </button>

              <div class="collapse {{ $item['active'] ? 'show' : '' }}" id="{{ $collapseId }}">
                <ul class="sidebar-submenu">
                  @foreach ($item['children'] as $child)
                    @php
                      $hasGrandChildren = ! empty($child['children']);
                      $childCollapseId = 'navCollapse_'.preg_replace('/[^a-zA-Z0-9_-]/', '_', $child['id']);
                    @endphp
                    <li>
                      @if ($hasGrandChildren)
                        <button
                          type="button"
                          class="sidebar-sublink {{ $child['active'] ? 'active' : '' }}"
                          data-bs-toggle="collapse"
                          data-bs-target="#{{ $childCollapseId }}"
                          aria-expanded="{{ $child['active'] ? 'true' : 'false' }}"
                          aria-controls="{{ $childCollapseId }}"
                        >
                          <span class="d-inline-flex align-items-center gap-2 overflow-hidden">
                            @if ($child['icon'])
                              <i class="bi {{ $child['icon'] }}"></i>
                            @endif
                            <span class="text-truncate">{{ $child['label'] }}</span>
                          </span>
                          <i class="bi bi-chevron-down submenu-chevron"></i>
                        </button>

                        <div class="collapse {{ $child['active'] ? 'show' : '' }}" id="{{ $childCollapseId }}">
                          <ul class="sidebar-submenu-l3">
                            @foreach ($child['children'] as $grandChild)
                              <li>
                                <a
                                  href="{{ $grandChild['url'] }}"
                                  @if ($grandChild['target']) target="{{ $grandChild['target'] }}" @endif
                                  class="sidebar-sublink {{ $grandChild['active'] ? 'active' : '' }}"
                                >
                                  <span class="text-truncate">{{ $grandChild['label'] }}</span>
                                  @if ($grandChild['badge'] !== null)
                                    <span class="badge bg-{{ $grandChild['badge_variant'] }}-subtle text-{{ $grandChild['badge_variant'] }}-emphasis rounded-pill" style="font-size: 0.66rem;">{{ $grandChild['badge'] }}</span>
                                  @endif
                                </a>
                              </li>
                            @endforeach
                          </ul>
                        </div>
                      @else
                        <a
                          href="{{ $child['url'] }}"
                          @if ($child['target']) target="{{ $child['target'] }}" @endif
                          class="sidebar-sublink {{ $child['active'] ? 'active' : '' }}"
                        >
                          <span class="d-inline-flex align-items-center gap-2 overflow-hidden">
                            @if ($child['icon'])
                              <i class="bi {{ $child['icon'] }}"></i>
                            @endif
                            <span class="text-truncate">{{ $child['label'] }}</span>
                          </span>
                          @if ($child['badge'] !== null)
                            <span class="badge bg-{{ $child['badge_variant'] }}-subtle text-{{ $child['badge_variant'] }}-emphasis rounded-pill" style="font-size: 0.66rem;">{{ $child['badge'] }}</span>
                          @endif
                        </a>
                      @endif
                    </li>
                  @endforeach
                </ul>
              </div>
            @else
              <a
                href="{{ $item['url'] }}"
                @if ($item['target']) target="{{ $item['target'] }}" @endif
                class="sidebar-link {{ $item['active'] ? 'active' : '' }}"
              >
                @if ($item['icon'])
                  <span class="sidebar-icon"><i class="bi {{ $item['icon'] }}"></i></span>
                @endif
                <span class="sidebar-text">{{ $item['label'] }}</span>
                @if ($item['badge'] !== null)
                  <span class="badge bg-{{ $item['badge_variant'] }}-subtle text-{{ $item['badge_variant'] }}-emphasis rounded-pill" style="font-size: 0.68rem;">{{ $item['badge'] }}</span>
                @endif
              </a>
            @endif
          </li>
        @endforeach
      </ul>
    @endforeach
  </div>
</aside>
