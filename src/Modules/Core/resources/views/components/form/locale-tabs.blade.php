@props([
    'id' => null,
    'locales' => null,
    'activeLocale' => null,
    'errorBag' => 'default',
    'wrapperClass' => 'mb-3',
])

@php
    $tabId = $id ?? 'locale-tabs-'.substr(md5((string) uniqid('', true)), 0, 8);
    $supportedLocales = is_array($locales) && $locales !== []
        ? $locales
        : (array) config('locales.supported', [
            'fa' => ['native' => 'فارسی', 'code' => 'FA', 'dir' => 'rtl', 'flag' => 'ir'],
        ]);
    $defaultLocale = $activeLocale ?? (string) config('locales.default', array_key_first($supportedLocales));
    if (! array_key_exists($defaultLocale, $supportedLocales)) {
        $defaultLocale = (string) array_key_first($supportedLocales);
    }

    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $errorKeys = $bag ? $bag->keys() : [];
@endphp

<div @class(['gamino-locale-tabs', $wrapperClass => filled($wrapperClass)]) data-locale-tabs id="{{ $tabId }}">
    @if (count($supportedLocales) > 1)
        <ul class="nav nav-tabs gamino-locale-nav mb-3" role="tablist">
            @foreach ($supportedLocales as $localeCode => $meta)
                @php
                    $isActive = $localeCode === $defaultLocale;
                    $paneId = "{$tabId}-pane-{$localeCode}";
                    $hasLocaleError = false;
                    foreach ($errorKeys as $ek) {
                        if (str_ends_with($ek, ".{$localeCode}") || str_contains($ek, ".{$localeCode}.")) {
                            $hasLocaleError = true;
                            break;
                        }
                    }
                @endphp
                <li class="nav-item" role="presentation">
                    <button
                        type="button"
                        @class(['nav-link d-inline-flex align-items-center gap-2', 'active' => $isActive])
                        id="{{ $tabId }}-tab-{{ $localeCode }}"
                        data-bs-toggle="tab"
                        data-bs-target="#{{ $paneId }}"
                        role="tab"
                        aria-controls="{{ $paneId }}"
                        aria-selected="{{ $isActive ? 'true' : 'false' }}"
                    >
                        @if (! empty($meta['flag']))
                            <x-core::ui.flag :code="$meta['flag']" size="16" />
                        @endif
                        <span>{{ $meta['native'] ?? strtoupper($localeCode) }}</span>
                        <span class="badge text-bg-light border text-uppercase" style="font-size: 0.65rem;">{{ $meta['code'] ?? $localeCode }}</span>
                        @if ($hasLocaleError)
                            <span class="badge rounded-pill text-bg-danger" style="width: 8px; height: 8px; padding: 0;" title="Error"></span>
                        @endif
                    </button>
                </li>
            @endforeach
        </ul>
    @endif

    <div class="tab-content">
        @foreach ($supportedLocales as $localeCode => $meta)
            @php
                $isActive = $localeCode === $defaultLocale;
                $paneId = "{$tabId}-pane-{$localeCode}";
                $dir = $meta['dir'] ?? 'rtl';
                $namedSlot = ${$localeCode} ?? null;
            @endphp
            <div
                @class(['tab-pane fade', 'show active' => $isActive])
                id="{{ $paneId }}"
                role="tabpanel"
                aria-labelledby="{{ $tabId }}-tab-{{ $localeCode }}"
                dir="{{ $dir }}"
            >
                @if ($namedSlot instanceof \Illuminate\View\ComponentSlot)
                    {{ $namedSlot }}
                @elseif ($isActive)
                    {{ $slot }}
                @endif
            </div>
        @endforeach
    </div>
</div>
