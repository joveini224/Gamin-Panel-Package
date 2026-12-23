@php
  $authUser = auth()->user();
  $userName = $authUser?->name ?? __('core::common.default_user_name');
  $userAvatarUrl = $authUser?->avatarUrl('thumb');
  $notifUnread = 0;
  $recentNotifications = collect();
  if ($authUser !== null && app()->bound(\Gamino\Panel\Modules\Core\Services\NotificationService::class)) {
      try {
          $notifService = app(\Gamino\Panel\Modules\Core\Services\NotificationService::class);
          $notifUnread = $notifService->unreadCountForUser($authUser);
          $recentNotifications = $notifService->recentForUser($authUser, 6);
      } catch (\Throwable) {
          // Table not migrated yet
      }
  }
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
    <div class="dropdown">
      <button class="topbar-icon-btn position-relative" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('core::common.notifications') }}">
        <i class="bi bi-bell"></i>
        @if ($notifUnread > 0)
          <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
            {{ $notifUnread > 99 ? '99+' : $notifUnread }}
          </span>
        @endif
      </button>
      <div class="dropdown-menu dropdown-menu-end p-0 shadow-sm" style="width: 320px; max-width: 90vw;">
        <div class="d-flex align-items-center justify-content-between px-3 py-2 border-bottom">
          <span class="fw-semibold small">{{ __('core::common.notifications') }}</span>
          @if ($notifUnread > 0)
            <form method="POST" action="{{ route('core.notifications.read-all') }}">
              @csrf
              <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small">{{ __('core::common.mark_all_read') }}</button>
            </form>
          @endif
        </div>
        <div class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
          @forelse ($recentNotifications as $notif)
            <a href="{{ route('core.notifications.read', $notif) }}" class="list-group-item list-group-item-action py-2 px-3 {{ $notif->isRead() ? 'opacity-75' : 'bg-body-tertiary' }}">
              <div class="d-flex align-items-start gap-2">
                <i class="bi {{ $notif->icon ?: 'bi-bell' }} text-{{ $notif->type ?: 'primary' }} mt-1"></i>
                <div class="flex-grow-1 min-w-0">
                  <div class="small fw-semibold text-truncate">{{ $notif->title }}</div>
                  @if ($notif->body)
                    <div class="text-muted text-truncate" style="font-size: 0.78rem;">{{ $notif->body }}</div>
                  @endif
                  <div class="text-muted" style="font-size: 0.7rem;">{{ $notif->created_at?->diffForHumans() }}</div>
                </div>
              </div>
            </a>
          @empty
            <div class="p-3 text-center text-muted small">{{ __('core::common.no_notifications') }}</div>
          @endforelse
        </div>
      </div>
    </div>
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
