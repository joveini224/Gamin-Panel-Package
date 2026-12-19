@php
  $currentLocale = app()->getLocale();
  $currentDir = (string) config("locales.supported.{$currentLocale}.dir", 'rtl');
  $defaultThemeMode = config('panel.theme.default_mode', 'light') === 'dark' ? 'dark' : 'light';
  $defaultThemeAccent = (string) config('panel.theme.default_accent', 'indigo');
  $allowAccentSwitch = (bool) config('panel.theme.allow_user_accent_switch', true);
  $themeAccents = collect((array) config('panel.theme.accents', []))
    ->map(static fn (array $meta, string $key): array => [
      'key' => $key,
      'hex' => (string) ($meta['hex'] ?? '#4f46e5'),
      'fa' => (string) ($meta['fa'] ?? $key),
      'en' => (string) ($meta['en'] ?? $key),
    ])
    ->values()
    ->all();
  $themeConfig = [
    'defaultTheme' => $defaultThemeMode,
    'defaultAccent' => $defaultThemeAccent,
    'allowAccentSwitch' => $allowAccentSwitch,
    'accents' => $themeAccents,
  ];
@endphp
<!DOCTYPE html>
<html lang="{{ $currentLocale }}" dir="{{ $currentDir }}" data-bs-theme="{{ $defaultThemeMode }}" data-accent="{{ $defaultThemeAccent }}">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>@yield('title', __('auth::login.page_title')) | {{ config('app.name', __('core::common.brand_name')) }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <link id="bs-css-rtl" rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" @if ($currentDir !== 'rtl') disabled @endif />
  <link id="bs-css-ltr" rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" @if ($currentDir !== 'ltr') disabled @endif />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />

  <script>
    window.GAMINO_THEME_CONFIG = @json($themeConfig);
    (function () {
      try {
        var cfg = window.GAMINO_THEME_CONFIG || {};
        var p = JSON.parse(localStorage.getItem("gamino_admin_prefs_v1") || "{}");
        var theme = (p.theme === "dark" || p.theme === "light") ? p.theme : (cfg.defaultTheme || "light");
        var allowedKeys = Array.isArray(cfg.accents) ? cfg.accents.map(function (a) { return a.key; }) : [];
        var accent = (cfg.allowAccentSwitch !== false && p.accent && (allowedKeys.length === 0 || allowedKeys.indexOf(p.accent) !== -1))
          ? p.accent
          : (cfg.defaultAccent || "indigo");
        document.documentElement.setAttribute("data-bs-theme", theme);
        document.documentElement.setAttribute("data-accent", accent);
      } catch (e) {}
    })();
  </script>

  <link rel="stylesheet" href="{{ \Gamino\Panel\Support\Panel::asset('css/admin.css') }}" />
  @stack('styles')
</head>
<body>
  <div class="auth-layout" id="@yield('page_id', 'loginPage')">
    <!-- Top Floating Utility Controls (Locale & Theme) -->
    <div class="auth-topbar">
      <x-core::ui.locale-switcher />
      <button type="button" class="topbar-icon-btn" id="topbarThemeToggle" aria-label="{{ __('core::common.toggle_theme') }}">
        <i class="bi bi-moon-stars" id="topbarThemeIcon"></i>
      </button>
    </div>

    <main class="auth-container">
      @yield('content')

      <div class="text-center mt-3 small text-muted">
        <span>{{ __('core::common.brand_name') }}</span> &bull; <span>{{ __('core::common.version') }}</span>
      </div>
    </main>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/app.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/components.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/request-validator.js') }}"></script>
  @include('core::partials.toasts')
  @stack('scripts')
</body>
</html>
