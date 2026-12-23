@props([
    'scope' => 'default',
    'locales' => null,
    'activeLocale' => null,
    'errorBag' => 'default',
])

@php
    $contentLocales = is_array($locales) && $locales !== []
        ? $locales
        : \Gamino\Panel\Support\Panel::contentLocales();

    $defaultLocale = $activeLocale ?? (string) config('locales.default', array_key_first($contentLocales));
    if (! array_key_exists($defaultLocale, $contentLocales)) {
        $defaultLocale = (string) array_key_first($contentLocales);
    }

    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $errorKeys = $bag ? $bag->keys() : [];
@endphp

@if (count($contentLocales) > 1)
    <div
        {{ $attributes->class(['btn-group btn-group-sm gamino-locale-switcher']) }}
        role="group"
        data-locale-switcher="{{ $scope }}"
        data-active-locale="{{ $defaultLocale }}"
    >
        @foreach ($contentLocales as $localeCode => $meta)
            @php
                $isActive = $localeCode === $defaultLocale;
                $hasLocaleError = false;
                foreach ($errorKeys as $ek) {
                    if (str_ends_with($ek, ".{$localeCode}") || str_contains($ek, ".{$localeCode}.")) {
                        $hasLocaleError = true;
                        break;
                    }
                }
            @endphp
            <button
                type="button"
                @class([
                    'btn d-inline-flex align-items-center gap-1',
                    'btn-primary active' => $isActive,
                    'btn-outline-secondary' => ! $isActive,
                ])
                data-locale-btn="{{ $localeCode }}"
                aria-pressed="{{ $isActive ? 'true' : 'false' }}"
            >
                @if (! empty($meta['flag']))
                    <x-core::ui.flag :code="$meta['flag']" size="14" />
                @endif
                <span>{{ $meta['native'] ?? strtoupper($localeCode) }}</span>
                @if ($hasLocaleError)
                    <span class="badge rounded-pill text-bg-danger" style="width: 7px; height: 7px; padding: 0;"></span>
                @endif
            </button>
        @endforeach
    </div>
@endif
