@php
  $authUser = auth()->user();
  $userName = $authUser?->name ?? __('core::common.default_user_name');
  $userAvatarUrl = $authUser?->avatarUrl('thumb');
@endphp

<header class="admin-topbar">
  <div class="d-flex align-items-center gap-2">
    <button type="button" class="topbar-icon-btn" id="sidebarToggleBtn"><i class="bi bi-list fs-5"></i></button>
    <button type="button" class="topbar-search-trigger d-none d-md-flex" data-bs-toggle="modal" data-bs-target="#searchModal">
      <span class="d-flex align-items-center gap-2"><i class="bi bi-search"></i><span>{{ __('core::common.search_pages') }}</span></span>
      <span class="kbd-shortcut">{{ __('core::common.shortcut_search') }}</span>
    </button>
  </div>

  <div class="d-flex align-items-center gap-1">
    <button type="button" class="topbar-icon-btn d-md-none" data-bs-toggle="modal" data-bs-target="#searchModal"><i class="bi bi-search"></i></button>
    <x-core::ui.locale-switcher class="me-1" />
    <button type="button" class="topbar-icon-btn" id="topbarThemeToggle" aria-label="{{ __('core::common.toggle_theme') }}"><i class="bi bi-moon-stars" id="topbarThemeIcon"></i></button>
    <div class="dropdown ms-1">
      <button class="topbar-user-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <x-core::ui.avatar :name="$userName" :src="$userAvatarUrl" size="sm" tone="primary" />
        <i class="bi bi-chevron-down topbar-user-chevron"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end topbar-user-menu">
        <li>
          <div class="topbar-user-header">
            <x-core::ui.avatar :name="$userName" :src="$userAvatarUrl" size="sm" tone="primary" class="flex-shrink-0" />
            <div class="topbar-user-meta">
              <div class="topbar-user-name">{{ $userName }}</div>
              <div class="topbar-user-email"><span class="ltr-inline">{{ $authUser?->email }}</span></div>
            </div>
          </div>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <a href="{{ route('auth.profile.edit') }}" class="dropdown-item d-flex align-items-center gap-2">
            <i class="bi bi-person-circle"></i>
            <span>{{ __('core::common.profile') }}</span>
          </a>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ route('auth.logout') }}" data-confirm-logout>
            @csrf
            <button type="submit" class="dropdown-item topbar-user-logout" data-action="logout">
              <i class="bi bi-box-arrow-right rtl-flip"></i>
              <span>{{ __('core::common.logout') }}</span>
            </button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</header>
