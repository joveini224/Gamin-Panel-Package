@props([
    'align' => 'end',
])

@php
    $supportedLocales = (array) config('locales.supported', []);
    $currentLocale = app()->getLocale();
    $activeMeta = $supportedLocales[$currentLocale] ?? reset($supportedLocales) ?: [
        'native' => strtoupper($currentLocale),
        'code' => strtoupper($currentLocale),
        'flag' => '',
    ];
@endphp

@if (count($supportedLocales) > 0)
    <div {{ $attributes->class(['dropdown']) }}>
        <button
            type="button"
            class="topbar-pill-btn"
            id="topbarLocaleDropdown"
            data-bs-toggle="dropdown"
            aria-expanded="false"
        >
            <x-core::ui.flag :code="$activeMeta['flag'] ?? ''" :size="18" />
            <span class="small fw-medium">{{ $activeMeta['native'] ?? strtoupper($currentLocale) }}</span>
            <i class="bi bi-chevron-down" style="font-size: 0.65rem; opacity: 0.7;"></i>
        </button>

        <ul class="dropdown-menu dropdown-menu-{{ $align }} gamino-locale-menu">
            @foreach ($supportedLocales as $localeKey => $localeMeta)
                @php
                    $isCurrent = $localeKey === $currentLocale;
                @endphp
                <li>
                    <a
                        href="{{ route('core.locale.switch', $localeKey) }}"
                        @class([
                            'dropdown-item gamino-locale-item',
                            'is-active' => $isCurrent,
                        ])
                    >
                        <span class="d-inline-flex align-items-center gap-2">
                            <x-core::ui.flag :code="$localeMeta['flag'] ?? ''" :size="16" />
                            <span>{{ $localeMeta['native'] ?? $localeMeta['name'] ?? strtoupper($localeKey) }}</span>
                        </span>

                        @if ($isCurrent)
                            <i class="bi bi-check2 gamino-locale-check"></i>
                        @else
                            <span class="gamino-locale-code ltr-inline">{{ $localeMeta['code'] ?? strtoupper($localeKey) }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
