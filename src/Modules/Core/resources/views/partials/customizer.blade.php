@php
  $currentLocale = app()->getLocale();
  $supportedLocales = (array) config('locales.supported', []);
@endphp
<div class="offcanvas offcanvas-end" tabindex="-1" id="themeCustomizer">
  <div class="offcanvas-header border-bottom">
    <div>
      <h6 class="offcanvas-title fw-bold mb-1">{{ __('core::customizer.title') }}</h6>
      <small class="text-muted">{{ __('core::customizer.subtitle') }}</small>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('core::common.close') }}"></button>
  </div>
  <div class="offcanvas-body d-flex flex-column gap-4">
    <div>
      <label class="form-label fw-semibold">{{ __('core::customizer.lang_label') }}</label>
      <div class="row g-2">
        @foreach ($supportedLocales as $localeKey => $localeMeta)
          <div class="col-6">
            <a
              href="{{ route('core.locale.switch', $localeKey) }}"
              @class([
                'btn w-100 d-inline-flex align-items-center justify-content-center gap-2',
                'btn-primary' => $currentLocale === $localeKey,
                'btn-light-subtle-border' => $currentLocale !== $localeKey,
              ])
            >
              <x-core::ui.flag :code="$localeMeta['flag'] ?? ''" :size="18" />
              <span>{{ $localeMeta['native'] ?? $localeMeta['name'] ?? strtoupper($localeKey) }}</span>
            </a>
          </div>
        @endforeach
      </div>
    </div>
    <div>
      <label class="form-label fw-semibold">{{ __('core::customizer.theme_label') }}</label>
      <div class="row g-2">
        <div class="col-6"><button type="button" class="btn btn-primary w-100" data-set-theme="light"><i class="bi bi-sun"></i> <span>{{ __('core::customizer.light') }}</span></button></div>
        <div class="col-6"><button type="button" class="btn btn-light-subtle-border w-100" data-set-theme="dark"><i class="bi bi-moon-stars"></i> <span>{{ __('core::customizer.dark') }}</span></button></div>
      </div>
    </div>
    <div class="mt-auto pt-3 border-top d-grid">
      <button type="button" class="btn btn-light-subtle-border" id="resetThemePrefsBtn"><i class="bi bi-arrow-counterclockwise"></i> <span>{{ __('core::customizer.reset_btn') }}</span></button>
    </div>
  </div>
</div>
