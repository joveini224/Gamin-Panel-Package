@php
  $defaultThemeMode = config('panel.theme.default_mode', 'light') === 'dark' ? 'dark' : 'light';
  $defaultThemeAccent = (string) config('panel.theme.default_accent', 'indigo');
  $allowAccentSwitch = (bool) config('panel.theme.allow_user_accent_switch', true);
  $allowedAccentKeys = array_keys((array) config('panel.theme.accents', []));
@endphp
<!DOCTYPE html>
<html lang="fa" dir="rtl" data-bs-theme="{{ $defaultThemeMode }}" data-accent="{{ $defaultThemeAccent }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $activePage['title'] }} — {{ __('core::common.nav_docs') }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="{{ \Gamino\Panel\Support\Panel::asset('css/admin.css') }}" />

  <script>
    (function () {
      try {
        var defaultTheme = @json($defaultThemeMode);
        var defaultAccent = @json($defaultThemeAccent);
        var allowAccentSwitch = @json($allowAccentSwitch);
        var allowedKeys = @json($allowedAccentKeys);
        var p = JSON.parse(localStorage.getItem("nova_admin_prefs_v1") || "{}");
        var theme = (p.theme === "dark" || p.theme === "light") ? p.theme : defaultTheme;
        var accent = (allowAccentSwitch && p.accent && (allowedKeys.length === 0 || allowedKeys.indexOf(p.accent) !== -1))
          ? p.accent
          : defaultAccent;
        document.documentElement.setAttribute("data-bs-theme", theme);
        document.documentElement.setAttribute("data-accent", accent);
      } catch (e) {}
    })();
  </script>

  <style>
    :root {
      --docs-header-h: 64px;
      --docs-sidebar-w: 276px;
      --docs-toc-w: 230px;
    }

    body {
      background-color: var(--admin-bg);
      color: var(--admin-text);
      font-family: 'Vazirmatn', 'Inter', sans-serif;
    }

    /* Sticky Topbar */
    .docs-header {
      position: sticky;
      top: 0;
      z-index: 1030;
      height: var(--docs-header-h);
      background: rgba(255, 255, 255, 0.88);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--admin-border);
    }

    [data-bs-theme="dark"] .docs-header {
      background: rgba(15, 23, 42, 0.88);
    }

    .docs-header-inner {
      max-width: 1440px;
      height: 100%;
      margin: 0 auto;
      padding: 0 1.25rem;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }

    .docs-area-nav {
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      padding: 0.22rem;
      border-radius: 0.7rem;
      background: var(--admin-surface-2);
      border: 1px solid var(--admin-border);
    }

    .docs-area-link {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.32rem 0.78rem;
      border-radius: 0.52rem;
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--admin-text-secondary);
      text-decoration: none;
      transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }

    .docs-area-link:hover {
      color: var(--admin-text);
    }

    .docs-area-link.active {
      background: var(--admin-surface);
      color: var(--bs-primary);
      box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
    }

    [data-bs-theme="dark"] .docs-area-link.active {
      background: rgba(var(--brand-rgb), 0.22);
      color: #e0e7ff;
    }

    .docs-search-box {
      position: relative;
      width: 260px;
      max-width: 100%;
    }

    .docs-search-box input {
      padding-inline-start: 2.1rem;
      padding-inline-end: 3.1rem;
      border-radius: 0.65rem;
      font-size: 0.84rem;
    }

    .docs-search-icon {
      position: absolute;
      top: 50%;
      inset-inline-start: 0.7rem;
      transform: translateY(-50%);
      color: var(--admin-text-muted);
      font-size: 0.85rem;
      pointer-events: none;
    }

    .docs-search-kbd {
      position: absolute;
      top: 50%;
      inset-inline-end: 0.55rem;
      transform: translateY(-50%);
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.68rem;
      padding: 0.1rem 0.35rem;
      border-radius: 0.3rem;
      border: 1px solid var(--admin-border);
      color: var(--admin-text-muted);
      background: var(--admin-surface);
      pointer-events: none;
    }

    /* Full-Text Search Dropdown Results */
    .docs-search-results {
      position: absolute;
      top: calc(100% + 0.45rem);
      inset-inline-end: 0;
      width: min(460px, calc(100vw - 2rem));
      max-height: 440px;
      overflow-y: auto;
      background: var(--admin-surface);
      border: 1px solid var(--admin-border);
      border-radius: 0.85rem;
      box-shadow: 0 18px 40px rgba(15, 23, 42, 0.16);
      padding: 0.45rem;
      z-index: 1060;
    }

    [data-bs-theme="dark"] .docs-search-results {
      box-shadow: 0 18px 44px rgba(0, 0, 0, 0.5);
    }

    .docs-search-item {
      display: block;
      padding: 0.6rem 0.75rem;
      border-radius: 0.6rem;
      text-decoration: none;
      color: var(--admin-text);
      transition: background-color 0.14s ease;
    }

    .docs-search-item:hover,
    .docs-search-item.is-active {
      background: rgba(var(--brand-rgb), 0.1);
    }

    .docs-search-item-meta {
      font-size: 0.72rem;
      color: var(--admin-text-muted);
      margin-bottom: 0.15rem;
    }

    .docs-search-item-title {
      font-size: 0.86rem;
      font-weight: 600;
      color: var(--bs-primary);
      margin-bottom: 0.2rem;
    }

    .docs-search-item-snippet {
      font-size: 0.78rem;
      color: var(--admin-text-secondary);
      line-height: 1.55;
    }

    .docs-search-item mark {
      background: rgba(var(--brand-rgb), 0.22);
      color: inherit;
      padding: 0 0.15rem;
      border-radius: 0.2rem;
      font-weight: 600;
    }

    /* Main 3-Column Laravel Docs Grid */
    .docs-layout {
      max-width: 1440px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: var(--docs-sidebar-w) minmax(0, 1fr) var(--docs-toc-w);
      gap: 0;
      min-height: calc(100vh - var(--docs-header-h));
    }

    /* Left/Start Sidebar */
    .docs-sidebar {
      position: sticky;
      top: var(--docs-header-h);
      height: calc(100vh - var(--docs-header-h));
      overflow-y: auto;
      padding: 1.5rem 1.15rem 2.5rem;
      border-inline-end: 1px solid var(--admin-border);
      background: var(--admin-surface);
    }

    .docs-nav-group {
      margin-bottom: 0.55rem;
    }

    .docs-nav-group-btn {
      width: 100%;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
      padding: 0.55rem 0.65rem;
      border: 1px solid transparent;
      border-radius: 0.55rem;
      background: transparent;
      color: var(--admin-text);
      font-size: 0.83rem;
      font-weight: 700;
      text-align: start;
      cursor: pointer;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .docs-nav-group-btn:hover {
      background: var(--admin-surface-hover);
    }

    .docs-nav-group-btn.is-current {
      background: rgba(var(--brand-rgb), 0.06);
      border-color: rgba(var(--brand-rgb), 0.18);
      color: var(--bs-primary);
    }

    .docs-nav-group-chevron {
      font-size: 0.72rem;
      color: var(--admin-text-muted);
      transition: transform 0.2s ease;
    }

    .docs-nav-group-btn[aria-expanded="true"] .docs-nav-group-chevron {
      transform: rotate(180deg);
    }

    .docs-nav-list {
      list-style: none;
      margin: 0.3rem 0 0.4rem;
      padding: 0;
      border-inline-start: 1px solid var(--admin-border);
      margin-inline-start: 0.95rem;
    }

    .docs-nav-link {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.45rem;
      padding: 0.4rem 0.8rem;
      margin-inline-start: -1px;
      border-inline-start: 2px solid transparent;
      font-size: 0.84rem;
      color: var(--admin-text-secondary);
      text-decoration: none;
      border-radius: 0.4rem 0 0 0.4rem;
      transition: color 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
    }

    .docs-nav-badge {
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.66rem;
      font-weight: 600;
      padding: 0.1rem 0.4rem;
      border-radius: 999px;
      background: rgba(var(--brand-rgb), 0.12);
      color: var(--bs-primary);
      flex-shrink: 0;
    }

    .docs-version-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.72rem;
      font-weight: 600;
      padding: 0.2rem 0.55rem;
      border-radius: 999px;
      border: 1px solid var(--admin-border);
      background: var(--admin-surface-hover);
      color: var(--admin-text-secondary);
      text-decoration: none;
      transition: border-color 0.15s ease, color 0.15s ease, background-color 0.15s ease;
    }

    .docs-version-pill:hover {
      border-color: var(--bs-primary);
      color: var(--bs-primary);
      background: rgba(var(--brand-rgb), 0.08);
    }

    .docs-sidebar-version {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
      padding: 0.65rem 0.8rem;
      margin-top: 1.25rem;
      border: 1px solid var(--admin-border);
      border-radius: 0.65rem;
      background: var(--admin-surface-hover);
      text-decoration: none;
      color: var(--admin-text-secondary);
      font-size: 0.78rem;
      transition: border-color 0.15s ease, color 0.15s ease;
    }

    .docs-sidebar-version:hover {
      border-color: var(--bs-primary);
      color: var(--admin-text);
    }

    .docs-nav-link:hover {
      color: var(--admin-text);
      background: var(--admin-surface-hover);
    }

    .docs-nav-link.active {
      color: var(--bs-primary);
      border-inline-start-color: var(--bs-primary);
      background: rgba(var(--brand-rgb), 0.08);
      font-weight: 600;
    }

    /* Center Article */
    .docs-main {
      padding: 2.25rem 2.75rem 4rem;
      min-width: 0;
    }

    .docs-breadcrumb {
      font-size: 0.8rem;
      color: var(--admin-text-muted);
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      gap: 0.4rem;
    }

    .docs-prose h1 {
      font-size: 1.85rem;
      font-weight: 800;
      letter-spacing: -0.01em;
      margin-bottom: 1.15rem;
      color: var(--admin-text);
    }

    .docs-prose h2 {
      font-size: 1.3rem;
      font-weight: 700;
      margin-top: 2.4rem;
      margin-bottom: 0.9rem;
      padding-bottom: 0.45rem;
      border-bottom: 1px solid var(--admin-border-subtle);
      scroll-margin-top: calc(var(--docs-header-h) + 1.25rem);
    }

    .docs-prose h3 {
      font-size: 1.04rem;
      font-weight: 600;
      margin-top: 1.5rem;
      margin-bottom: 0.65rem;
      scroll-margin-top: calc(var(--docs-header-h) + 1.25rem);
    }

    .docs-prose hr {
      margin: 2rem 0;
      border-color: var(--admin-border);
      opacity: 0.45;
    }

    .docs-prose p,
    .docs-prose li {
      line-height: 1.9;
      font-size: 0.94rem;
      color: var(--admin-text-secondary);
    }

    .docs-prose strong {
      color: var(--admin-text);
      font-weight: 600;
    }

    .docs-prose code:not(pre code) {
      direction: ltr;
      unicode-bidi: isolate;
      display: inline-block;
      padding: 0.08rem 0.42rem;
      border-radius: 0.35rem;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.81rem;
      background: rgba(var(--brand-rgb), 0.09);
      color: var(--bs-primary);
    }

    .docs-code-wrap {
      position: relative;
      margin: 1rem 0 1.45rem;
      border-radius: 0.85rem;
      overflow: hidden;
      background: #0f172a;
      border: 1px solid rgba(148, 163, 184, 0.16);
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
    }

    .docs-code-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0.45rem 0.9rem;
      background: rgba(255, 255, 255, 0.04);
      border-bottom: 1px solid rgba(148, 163, 184, 0.12);
      direction: ltr;
    }

    .docs-code-lang {
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.7rem;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: #94a3b8;
    }

    .docs-copy-btn {
      border: 1px solid rgba(255, 255, 255, 0.16);
      background: rgba(255, 255, 255, 0.06);
      color: #e2e8f0;
      border-radius: 0.4rem;
      padding: 0.18rem 0.55rem;
      font-size: 0.72rem;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease;
    }

    .docs-copy-btn:hover {
      background: rgba(255, 255, 255, 0.16);
      color: #ffffff;
    }

    .docs-prose pre {
      direction: ltr;
      text-align: left;
      background: transparent;
      color: #e2e8f0;
      padding: 1rem 1.15rem;
      overflow-x: auto;
      font-family: 'JetBrains Mono', monospace;
      font-size: 0.82rem;
      line-height: 1.7;
      margin: 0;
    }

    .docs-prose pre code {
      color: inherit;
      background: transparent;
      padding: 0;
    }

    .docs-prose blockquote {
      border-inline-start: 3.5px solid var(--bs-primary);
      background: rgba(var(--brand-rgb), 0.06);
      padding: 0.9rem 1.1rem;
      border-radius: 0.65rem;
      margin: 1.25rem 0;
    }

    .docs-prose blockquote p:last-child {
      margin-bottom: 0;
    }

    .docs-prose table {
      width: 100%;
      margin: 1rem 0 1.5rem;
      border-collapse: collapse;
      font-size: 0.86rem;
      background: var(--admin-surface);
      border-radius: 0.65rem;
      overflow: hidden;
    }

    .docs-prose th,
    .docs-prose td {
      border: 1px solid var(--admin-border);
      padding: 0.6rem 0.85rem;
      vertical-align: middle;
    }

    .docs-prose th {
      background: var(--admin-surface-hover);
      font-weight: 600;
      color: var(--admin-text);
    }

    /* Prev / Next Pagination Cards */
    .docs-pager {
      margin-top: 3rem;
      padding-top: 1.75rem;
      border-top: 1px solid var(--admin-border);
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 1rem;
    }

    .docs-pager-card {
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
      padding: 1rem 1.15rem;
      border-radius: 0.85rem;
      border: 1px solid var(--admin-border);
      background: var(--admin-surface);
      text-decoration: none;
      transition: border-color 0.16s ease, box-shadow 0.16s ease, transform 0.16s ease;
    }

    .docs-pager-card:hover {
      border-color: var(--bs-primary);
      box-shadow: var(--admin-shadow-sm);
      transform: translateY(-1px);
    }

    .docs-pager-label {
      font-size: 0.74rem;
      color: var(--admin-text-muted);
    }

    .docs-pager-title {
      font-size: 0.92rem;
      font-weight: 600;
      color: var(--bs-primary);
    }

    /* Right/End Table of Contents */
    .docs-toc {
      position: sticky;
      top: var(--docs-header-h);
      height: calc(100vh - var(--docs-header-h));
      overflow-y: auto;
      padding: 2rem 1rem 2rem 1.25rem;
    }

    .docs-toc-title {
      font-size: 0.74rem;
      font-weight: 700;
      color: var(--admin-text);
      margin-bottom: 0.65rem;
    }

    .docs-toc-list {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .docs-toc-link {
      display: block;
      font-size: 0.8rem;
      color: var(--admin-text-muted);
      text-decoration: none;
      line-height: 1.5;
      transition: color 0.15s ease;
    }

    .docs-toc-link.is-h3 {
      padding-inline-start: 0.85rem;
      font-size: 0.76rem;
    }

    .docs-toc-link:hover,
    .docs-toc-link.active {
      color: var(--bs-primary);
      font-weight: 600;
    }

    @media (max-width: 1199.98px) {
      .docs-layout {
        grid-template-columns: var(--docs-sidebar-w) minmax(0, 1fr);
      }
      .docs-toc {
        display: none;
      }
    }

    @media (max-width: 991.98px) {
      .docs-layout {
        grid-template-columns: minmax(0, 1fr);
      }
      .docs-sidebar {
        display: none;
      }
      .docs-main {
        padding: 1.5rem 1rem 3rem;
      }
      .docs-search-box {
        display: none;
      }
      .docs-pager {
        grid-template-columns: 1fr;
      }
    }
  </style>
</head>
<body>
  <!-- Sticky Topbar -->
  <header class="docs-header">
    <div class="docs-header-inner">
      <div class="d-flex align-items-center gap-2">
        <button
          type="button"
          class="btn btn-sm btn-light-subtle-border d-lg-none"
          data-bs-toggle="offcanvas"
          data-bs-target="#docsMobileSidebar"
          aria-label="Menu"
        >
          <i class="bi bi-list fs-5"></i>
        </button>

        <a href="{{ route('core.docs') }}" class="d-flex align-items-center gap-2 text-decoration-none">
          <span class="brand-logo-box"><i class="bi bi-book-half"></i></span>
          <div class="d-flex align-items-center gap-2">
            <span class="fw-bold text-body">{{ config('app.name', 'Gamino Panel') }}</span>
            <span class="badge bg-primary-subtle text-primary-emphasis fw-semibold">Docs</span>
          </div>
        </a>

        <a
          href="{{ route('core.docs', ['section' => 'changelog']) }}"
          class="docs-version-pill d-none d-sm-inline-flex"
          title="تاریخچه تغییرات و ورژن پکیج"
        >
          <i class="bi bi-tag"></i>
          <span>v{{ $panelVersion ?? '1.0.0' }}</span>
        </a>

        <nav class="docs-area-nav d-none d-md-inline-flex ms-2" aria-label="Documentation Sections">
          @foreach ($areas as $area)
            <a
              href="{{ route('core.docs', ['section' => $area['first_slug']]) }}"
              @class(['docs-area-link', 'active' => $area['key'] === ($activeArea['key'] ?? '')])
            >
              <i class="bi {{ $area['icon'] }}"></i>
              <span>{{ $area['title'] }}</span>
            </a>
          @endforeach
        </nav>
      </div>

      <div class="d-flex align-items-center gap-2">
        <div class="docs-search-box" id="docsSearchBox">
          <i class="bi bi-search docs-search-icon"></i>
          <input type="text" id="docsSearchInput" class="form-control form-control-sm" placeholder="جستجو در کل مستندات..." autocomplete="off" />
          <span class="docs-search-kbd">Ctrl K</span>
          <div id="docsSearchResults" class="docs-search-results d-none" role="listbox"></div>
        </div>

        <button type="button" class="btn btn-sm btn-light-subtle-border" id="docsThemeToggle" title="{{ __('core::common.toggle_theme') }}">
          <i class="bi bi-moon-stars" id="docsThemeIcon"></i>
        </button>

        <a href="{{ auth()->check() ? route('dashboard.index') : route('login') }}" class="btn btn-sm btn-primary">
          <i class="bi bi-grid-1x2 me-1"></i>
          <span>{{ auth()->check() ? __('core::common.nav_dashboard') : 'ورود به پنل' }}</span>
        </a>
      </div>
    </div>
  </header>

  <!-- Mobile Offcanvas Sidebar -->
  <div class="offcanvas offcanvas-start" tabindex="-1" id="docsMobileSidebar">
    <div class="offcanvas-header border-bottom">
      <h5 class="offcanvas-title fw-bold d-flex align-items-center gap-2">
        <i class="bi bi-book-half text-primary"></i>
        <span>{{ __('core::common.nav_docs') }}</span>
      </h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('core::common.close') }}"></button>
    </div>
    <div class="offcanvas-body">
      <div class="docs-area-nav d-flex w-100 mb-3">
        @foreach ($areas as $area)
          <a
            href="{{ route('core.docs', ['section' => $area['first_slug']]) }}"
            @class(['docs-area-link flex-fill justify-content-center', 'active' => $area['key'] === ($activeArea['key'] ?? '')])
          >
            <i class="bi {{ $area['icon'] }}"></i>
            <span>{{ $area['title'] }}</span>
          </a>
        @endforeach
      </div>

      @foreach ($navigation as $groupIndex => $group)
        @php
          $groupHasActive = collect($group['items'])->contains(fn ($i) => $i['slug'] === $activePage['slug']);
          $mobileCollapseId = 'docsMobileGroup'.$groupIndex;
        @endphp
        <div class="docs-nav-group">
          <button
            type="button"
            @class(['docs-nav-group-btn', 'is-current' => $groupHasActive])
            data-bs-toggle="collapse"
            data-bs-target="#{{ $mobileCollapseId }}"
            aria-expanded="{{ $groupHasActive ? 'true' : 'false' }}"
            aria-controls="{{ $mobileCollapseId }}"
          >
            <span class="d-flex align-items-center gap-2">
              <i class="bi {{ $group['icon'] }} text-primary"></i>
              <span>{{ $group['group'] }}</span>
            </span>
            <i class="bi bi-chevron-down docs-nav-group-chevron"></i>
          </button>
          <div id="{{ $mobileCollapseId }}" @class(['collapse', 'show' => $groupHasActive])>
            <ul class="docs-nav-list">
              @foreach ($group['items'] as $item)
                <li>
                  <a
                    href="{{ route('core.docs', ['section' => $item['slug']]) }}"
                    @class(['docs-nav-link', 'active' => $item['slug'] === $activePage['slug']])
                  >
                    <span>{{ $item['title'] }}</span>
                    @if (! empty($item['badge']))
                      <span class="docs-nav-badge">{{ $item['badge'] }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <!-- 3-Column Docs Shell -->
  <div class="docs-layout">
    <!-- Desktop Sidebar -->
    <aside class="docs-sidebar" id="docsDesktopSidebar">
      @foreach ($navigation as $groupIndex => $group)
        @php
          $groupHasActive = collect($group['items'])->contains(fn ($i) => $i['slug'] === $activePage['slug']);
          $desktopCollapseId = 'docsDesktopGroup'.$groupIndex;
        @endphp
        <div class="docs-nav-group" data-docs-group>
          <button
            type="button"
            @class(['docs-nav-group-btn', 'is-current' => $groupHasActive])
            data-bs-toggle="collapse"
            data-bs-target="#{{ $desktopCollapseId }}"
            aria-expanded="{{ $groupHasActive ? 'true' : 'false' }}"
            aria-controls="{{ $desktopCollapseId }}"
          >
            <span class="d-flex align-items-center gap-2">
              <i class="bi {{ $group['icon'] }} text-primary"></i>
              <span>{{ $group['group'] }}</span>
            </span>
            <i class="bi bi-chevron-down docs-nav-group-chevron"></i>
          </button>
          <div id="{{ $desktopCollapseId }}" @class(['collapse', 'show' => $groupHasActive])>
            <ul class="docs-nav-list">
              @foreach ($group['items'] as $item)
                <li data-docs-item="{{ mb_strtolower($item['title'].' '.$group['group'].' '.$item['slug']) }}">
                  <a
                    href="{{ route('core.docs', ['section' => $item['slug']]) }}"
                    @class(['docs-nav-link', 'active' => $item['slug'] === $activePage['slug']])
                  >
                    <span>{{ $item['title'] }}</span>
                    @if (! empty($item['badge']))
                      <span class="docs-nav-badge">{{ $item['badge'] }}</span>
                    @endif
                  </a>
                </li>
              @endforeach
            </ul>
          </div>
        </div>
      @endforeach

      <a href="{{ route('core.docs', ['section' => 'changelog']) }}" class="docs-sidebar-version">
        <span class="d-flex align-items-center gap-2">
          <i class="bi bi-box-seam text-primary"></i>
          <span class="fw-semibold" dir="ltr">gamino/panel</span>
        </span>
        <span class="docs-nav-badge">v{{ $panelVersion ?? '1.0.0' }}</span>
      </a>
    </aside>

    <!-- Main Documentation Content -->
    <main class="docs-main">
      <div class="docs-breadcrumb">
        <span>{{ $activePage['area_title'] }}</span>
        <i class="bi bi-chevron-left" style="font-size: 0.68rem;"></i>
        <span>{{ $activePage['group'] }}</span>
        <i class="bi bi-chevron-left" style="font-size: 0.68rem;"></i>
        <span class="text-body fw-medium">{{ $activePage['title'] }}</span>
      </div>

      <article class="docs-prose" id="docsProse">
        {!! $contentHtml !!}
      </article>

      <!-- Previous / Next Navigation -->
      <nav class="docs-pager" aria-label="Pagination">
        @if ($prevPage)
          <a href="{{ route('core.docs', ['section' => $prevPage['slug']]) }}" class="docs-pager-card">
            <span class="docs-pager-label"><i class="bi bi-arrow-right me-1"></i>بخش قبلی</span>
            <span class="docs-pager-title">{{ $prevPage['title'] }}</span>
          </a>
        @else
          <div></div>
        @endif

        @if ($nextPage)
          <a href="{{ route('core.docs', ['section' => $nextPage['slug']]) }}" class="docs-pager-card text-start">
            <span class="docs-pager-label">بخش بعدی<i class="bi bi-arrow-left ms-1"></i></span>
            <span class="docs-pager-title">{{ $nextPage['title'] }}</span>
          </a>
        @endif
      </nav>
    </main>

    <!-- Right/End On-This-Page TOC -->
    <aside class="docs-toc" id="docsTocAside">
      <div class="docs-toc-title">در این صفحه</div>
      <ul class="docs-toc-list" id="docsTocList"></ul>
    </aside>
  </div>

  <script id="docsSearchIndexData" type="application/json">{!! json_encode($searchIndex, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const prose = document.getElementById('docsProse');
      const tocList = document.getElementById('docsTocList');
      const tocAside = document.getElementById('docsTocAside');

      // 1. Wrap tables & enhance code blocks with language badge + Copy button
      if (prose) {
        prose.querySelectorAll('table').forEach((table) => {
          const wrapper = document.createElement('div');
          wrapper.className = 'table-responsive';
          table.parentNode.insertBefore(wrapper, table);
          wrapper.appendChild(table);
        });

        prose.querySelectorAll('pre').forEach((pre) => {
          const codeEl = pre.querySelector('code');
          const langClass = Array.from(codeEl?.classList || []).find((c) => c.startsWith('language-'));
          const langLabel = langClass ? langClass.replace('language-', '') : 'code';

          const wrap = document.createElement('div');
          wrap.className = 'docs-code-wrap';

          const bar = document.createElement('div');
          bar.className = 'docs-code-bar';

          const langSpan = document.createElement('span');
          langSpan.className = 'docs-code-lang';
          langSpan.textContent = langLabel;

          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'docs-copy-btn';
          btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy';
          btn.addEventListener('click', async () => {
            const text = codeEl?.innerText || pre.innerText;
            if (navigator.clipboard) {
              await navigator.clipboard.writeText(text);
              btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied';
              setTimeout(() => {
                btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy';
              }, 1400);
            }
          });

          bar.appendChild(langSpan);
          bar.appendChild(btn);

          pre.parentNode.insertBefore(wrap, pre);
          wrap.appendChild(bar);
          wrap.appendChild(pre);
        });

        // 2. Build "On This Page" TOC from h2 & h3
        const headings = Array.from(prose.querySelectorAll('h2, h3'));
        if (tocList && headings.length) {
          headings.forEach((heading, idx) => {
            if (!heading.id) {
              heading.id = 'section-' + (idx + 1);
            }
            const li = document.createElement('li');
            const a = document.createElement('a');
            a.href = '#' + heading.id;
            a.className = 'docs-toc-link' + (heading.tagName === 'H3' ? ' is-h3' : '');
            a.textContent = heading.textContent;
            li.appendChild(a);
            tocList.appendChild(li);
          });

          const tocLinks = Array.from(tocList.querySelectorAll('.docs-toc-link'));
          const observer = new IntersectionObserver(
            (entries) => {
              entries.forEach((entry) => {
                if (entry.isIntersecting) {
                  tocLinks.forEach((link) => {
                    link.classList.toggle('active', link.getAttribute('href') === '#' + entry.target.id);
                  });
                }
              });
            },
            { rootMargin: '-80px 0px -70% 0px', threshold: 0.1 }
          );
          headings.forEach((h) => observer.observe(h));
        } else if (tocAside) {
          tocAside.style.display = 'none';
        }
      }

      // 3. Full-Text Search across ALL docs (titles, headings, prose, code) + Ctrl+K
      const searchInput = document.getElementById('docsSearchInput');
      const searchBox = document.getElementById('docsSearchBox');
      const searchResults = document.getElementById('docsSearchResults');
      const indexEl = document.getElementById('docsSearchIndexData');
      let searchIndex = [];
      try {
        searchIndex = JSON.parse(indexEl?.textContent || '[]');
      } catch {}

      function escapeHtml(str) {
        return String(str ?? '')
          .replaceAll('&', '&amp;')
          .replaceAll('<', '&lt;')
          .replaceAll('>', '&gt;')
          .replaceAll('"', '&quot;');
      }

      function highlightText(text, terms) {
        let escaped = escapeHtml(text);
        terms.forEach((term) => {
          if (!term) return;
          const safe = term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
          escaped = escaped.replace(new RegExp(`(${safe})`, 'gi'), '<mark>$1</mark>');
        });
        return escaped;
      }

      function buildSnippet(content, terms) {
        if (!content) return '';
        const lower = content.toLowerCase();
        let pos = -1;
        for (const term of terms) {
          const idx = lower.indexOf(term.toLowerCase());
          if (idx !== -1 && (pos === -1 || idx < pos)) pos = idx;
        }
        const start = pos > 45 ? pos - 45 : 0;
        const slice = content.slice(start, start + 150).trim();
        return (start > 0 ? '...' : '') + slice + (start + 150 < content.length ? '...' : '');
      }

      if (searchInput && searchResults) {
        let activeIdx = -1;

        function closeResults() {
          searchResults.classList.add('d-none');
          activeIdx = -1;
        }

        function renderSearch(query) {
          const cleaned = query.trim();
          if (!cleaned) {
            closeResults();
            return;
          }

          const terms = cleaned.toLowerCase().split(/\s+/).filter(Boolean);
          const scored = [];

          searchIndex.forEach((entry) => {
            const titleHay = `${entry.page} ${entry.heading} ${entry.group}`.toLowerCase();
            const bodyHay = `${entry.content || ''}`.toLowerCase();
            const allHay = `${titleHay} ${bodyHay}`;

            if (!terms.every((t) => allHay.includes(t))) return;

            let score = 0;
            terms.forEach((t) => {
              if (entry.heading.toLowerCase().includes(t)) score += 10;
              if (entry.page.toLowerCase().includes(t)) score += 6;
              if (bodyHay.includes(t)) score += 2;
            });

            scored.push({ entry, score });
          });

          scored.sort((a, b) => b.score - a.score);
          const top = scored.slice(0, 12);
          activeIdx = top.length ? 0 : -1;

          if (!top.length) {
            searchResults.innerHTML = `<div class="p-3 text-center small text-muted"><i class="bi bi-search d-block fs-5 mb-1 opacity-50"></i>نتیجه‌ای برای «${escapeHtml(cleaned)}» یافت نشد.</div>`;
          } else {
            searchResults.innerHTML = top
              .map(({ entry }, idx) => {
                const snippet = buildSnippet(entry.content, terms);
                return `
                  <a href="${escapeHtml(entry.url)}" class="docs-search-item ${idx === 0 ? 'is-active' : ''}" data-search-result-idx="${idx}">
                    <div class="docs-search-item-meta">${escapeHtml(entry.group)} &rsaquo; ${escapeHtml(entry.page)}</div>
                    <div class="docs-search-item-title">${highlightText(entry.heading, terms)}</div>
                    ${snippet ? `<div class="docs-search-item-snippet">${highlightText(snippet, terms)}</div>` : ''}
                  </a>`;
              })
              .join('');
          }

          searchResults.classList.remove('d-none');
        }

        searchInput.addEventListener('input', () => renderSearch(searchInput.value));
        searchInput.addEventListener('focus', () => {
          if (searchInput.value.trim()) renderSearch(searchInput.value);
        });

        searchInput.addEventListener('keydown', (e) => {
          const items = Array.from(searchResults.querySelectorAll('.docs-search-item'));
          if (!items.length) return;

          if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIdx = (activeIdx + 1) % items.length;
          } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIdx = (activeIdx - 1 + items.length) % items.length;
          } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
            e.preventDefault();
            window.location.href = items[activeIdx].getAttribute('href');
            return;
          } else if (e.key === 'Escape') {
            closeResults();
            return;
          } else {
            return;
          }

          items.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
          items[activeIdx]?.scrollIntoView({ block: 'nearest' });
        });

        document.addEventListener('click', (e) => {
          if (searchBox && !searchBox.contains(e.target)) {
            closeResults();
          }
        });

        document.addEventListener('keydown', (e) => {
          if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            searchInput.focus();
            searchInput.select();
          }
        });
      }

      // 4. Theme Toggle
      const themeBtn = document.getElementById('docsThemeToggle');
      const themeIcon = document.getElementById('docsThemeIcon');
      function syncThemeIcon() {
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        if (themeIcon) {
          themeIcon.className = isDark ? 'bi bi-sun' : 'bi bi-moon-stars';
        }
      }
      syncThemeIcon();
      themeBtn?.addEventListener('click', () => {
        const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try {
          const prefs = JSON.parse(localStorage.getItem('nova_admin_prefs_v1') || '{}');
          prefs.theme = next;
          localStorage.setItem('nova_admin_prefs_v1', JSON.stringify(prefs));
        } catch {}
        syncThemeIcon();
      });
    });
  </script>
</body>
</html>
