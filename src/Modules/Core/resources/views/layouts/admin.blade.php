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
  <title>@yield('title', __('core::common.nav_dashboard')) | {{ config('app.name', __('core::common.brand_name')) }}</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&family=Vazirmatn:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

  <link id="bs-css-rtl" rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" @if ($currentDir !== 'rtl') disabled @endif />
  <link id="bs-css-ltr" rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" @if ($currentDir !== 'ltr') disabled @endif />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@majidh1/jalalidatepicker@0.9.6/dist/jalalidatepicker.min.css" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/suneditor@2.47.6/dist/css/suneditor.min.css" />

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
  <div class="admin-layout" id="@yield('page_id', 'adminPage')">
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    @include('core::partials.sidebar')

    <div class="admin-main">
      @include('core::partials.topbar')

      <main class="admin-content">
        @yield('content')
      </main>

      @include('core::partials.footer')
    </div>
  </div>

  @include('core::partials.search-modal')
  @if (\Gamino\Panel\Support\Panel::moduleEnabled('media'))
    <x-media::modal />
  @endif

  <div class="modal fade" id="gaminoEditorImageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fs-6 fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-image text-primary"></i>
            <span>{{ $currentLocale === 'fa' ? 'درج تصویر در متن' : 'Insert Image' }}</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('core::common.close') }}"></button>
        </div>
        <div class="modal-body">
          @if (\Gamino\Panel\Support\Panel::moduleEnabled('media'))
            <div class="d-grid mb-3">
              <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center gap-2" data-ed-img-browse>
                <i class="bi bi-folder2-open"></i>
                <span>{{ $currentLocale === 'fa' ? 'انتخاب یا آپلود از فایل منیجر' : 'Choose or Upload from File Manager' }}</span>
              </button>
            </div>
            <div class="text-center text-muted small mb-3">{{ $currentLocale === 'fa' ? '— یا وارد کردن لینک مستقیم تصویر —' : '— or paste direct image URL —' }}</div>
          @endif
          <div class="mb-3">
            <label class="form-label small fw-medium">{{ $currentLocale === 'fa' ? 'آدرس تصویر (URL)' : 'Image URL' }}</label>
            <input type="url" class="form-control ltr-inline" dir="ltr" placeholder="https://example.com/image.jpg" data-ed-img-url />
          </div>
          <div class="mb-3">
            <label class="form-label small fw-medium">{{ $currentLocale === 'fa' ? 'متن جایگزین (Alt)' : 'Alternative Text (Alt)' }}</label>
            <input type="text" class="form-control" data-ed-img-alt />
          </div>
          <div class="border rounded-3 p-2 bg-body-tertiary text-center d-none" data-ed-img-preview-box>
            <img src="" alt="" class="img-fluid rounded" style="max-height: 160px;" data-ed-img-preview />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('core::common.close') }}</button>
          <button type="button" class="btn btn-sm btn-primary" data-ed-img-insert>
            <i class="bi bi-check2-circle me-1"></i>{{ $currentLocale === 'fa' ? 'درج تصویر' : 'Insert Image' }}
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="gaminoEditorMediaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title fs-6 fw-semibold d-flex align-items-center gap-2">
            <i class="bi bi-camera-video text-primary"></i>
            <span>{{ $currentLocale === 'fa' ? 'درج رسانه (ویدیو، صوت یا فایل)' : 'Insert Media (Video, Audio, or File)' }}</span>
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('core::common.close') }}"></button>
        </div>
        <div class="modal-body">
          @if (\Gamino\Panel\Support\Panel::moduleEnabled('media'))
            <div class="d-grid mb-3">
              <button type="button" class="btn btn-outline-primary d-inline-flex align-items-center justify-content-center gap-2" data-ed-media-browse>
                <i class="bi bi-folder2-open"></i>
                <span>{{ $currentLocale === 'fa' ? 'انتخاب یا آپلود از فایل منیجر' : 'Choose or Upload from File Manager' }}</span>
              </button>
            </div>
            <div class="text-center text-muted small mb-3">{{ $currentLocale === 'fa' ? '— یا وارد کردن لینک مستقیم (MP4، MP3، آپارات، یوتیوب، فایل) —' : '— or paste direct URL (MP4, MP3, YouTube, Vimeo, file) —' }}</div>
          @endif
          <div class="mb-3">
            <label class="form-label small fw-medium">{{ $currentLocale === 'fa' ? 'آدرس رسانه (URL)' : 'Media URL' }}</label>
            <input type="url" class="form-control ltr-inline" dir="ltr" placeholder="https://example.com/video.mp4" data-ed-media-url />
          </div>
          <div class="mb-2">
            <label class="form-label small fw-medium">{{ $currentLocale === 'fa' ? 'عنوان / برچسب (اختیاری)' : 'Title / Label (Optional)' }}</label>
            <input type="text" class="form-control" data-ed-media-title />
          </div>
          <input type="hidden" data-ed-media-mime value="" />
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('core::common.close') }}</button>
          <button type="button" class="btn btn-sm btn-primary" data-ed-media-insert>
            <i class="bi bi-check2-circle me-1"></i>{{ $currentLocale === 'fa' ? 'درج رسانه' : 'Insert Media' }}
          </button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@majidh1/jalalidatepicker@0.9.6/dist/jalalidatepicker.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/suneditor@2.47.6/dist/suneditor.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/suneditor@2.47.6/dist/lang/fa.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/suneditor@2.47.6/dist/lang/en.js"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/app.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/components.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/media-manager.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/request-validator.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/datatable.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/nested-tree.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/icon-picker.js') }}"></script>
  <script src="{{ \Gamino\Panel\Support\Panel::asset('js/form-widgets.js') }}"></script>
  @include('core::partials.toasts')
  @stack('scripts')
</body>
</html>
