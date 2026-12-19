@props([
    'code' => '',
    'size' => 20,
])

@php
    $normalized = strtolower((string) $code);
    $width = (int) $size;
    $height = (int) round($width * 0.72);
@endphp

<span
    {{ $attributes->class(['d-inline-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden rounded-1 border']) }}
    style="width: {{ $width }}px; height: {{ $height }}px; border-color: rgba(15, 23, 42, 0.12) !important;"
    aria-hidden="true"
>
    @switch($normalized)
        @case('ir')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="6.67" y="0" fill="#239F40"/>
                <rect width="28" height="6.67" y="6.67" fill="#FFFFFF"/>
                <rect width="28" height="6.67" y="13.33" fill="#DA0000"/>
                <circle cx="14" cy="10" r="2.2" fill="none" stroke="#DA0000" stroke-width="1.1"/>
                <path d="M14 7.6v4.8" stroke="#DA0000" stroke-width="0.95" stroke-linecap="round"/>
            </svg>
            @break

        @case('gb')
        @case('uk')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="20" fill="#012169"/>
                <path d="M0 0 L28 20 M28 0 L0 20" stroke="#FFFFFF" stroke-width="3.6"/>
                <path d="M0 0 L28 20 M28 0 L0 20" stroke="#C8102E" stroke-width="1.8"/>
                <path d="M14 0 V20 M0 10 H28" stroke="#FFFFFF" stroke-width="5.6"/>
                <path d="M14 0 V20 M0 10 H28" stroke="#C8102E" stroke-width="3.2"/>
            </svg>
            @break

        @case('us')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="20" fill="#FFFFFF"/>
                <rect width="28" height="2" y="0" fill="#B22234"/>
                <rect width="28" height="2" y="4" fill="#B22234"/>
                <rect width="28" height="2" y="8" fill="#B22234"/>
                <rect width="28" height="2" y="12" fill="#B22234"/>
                <rect width="28" height="2" y="16" fill="#B22234"/>
                <rect width="12.5" height="10" fill="#3C3B6E"/>
            </svg>
            @break

        @case('sa')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="20" fill="#006C35"/>
                <rect x="6" y="7.5" width="16" height="2" rx="1" fill="#FFFFFF"/>
                <rect x="7" y="12" width="14" height="1.4" rx="0.7" fill="#FFFFFF"/>
            </svg>
            @break

        @case('tr')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="20" fill="#E30A17"/>
                <circle cx="11.5" cy="10" r="4.5" fill="#FFFFFF"/>
                <circle cx="12.8" cy="10" r="3.6" fill="#E30A17"/>
                <circle cx="16.8" cy="10" r="1.4" fill="#FFFFFF"/>
            </svg>
            @break

        @case('de')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="6.67" y="0" fill="#000000"/>
                <rect width="28" height="6.67" y="6.67" fill="#DD0000"/>
                <rect width="28" height="6.67" y="13.33" fill="#FFCE00"/>
            </svg>
            @break

        @case('fr')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="9.34" height="20" x="0" fill="#002395"/>
                <rect width="9.34" height="20" x="9.33" fill="#FFFFFF"/>
                <rect width="9.34" height="20" x="18.66" fill="#ED2939"/>
            </svg>
            @break

        @case('es')
            <svg viewBox="0 0 28 20" width="{{ $width }}" height="{{ $height }}" xmlns="http://www.w3.org/2000/svg">
                <rect width="28" height="5" y="0" fill="#AA151B"/>
                <rect width="28" height="10" y="5" fill="#F1BF00"/>
                <rect width="28" height="5" y="15" fill="#AA151B"/>
            </svg>
            @break

        @default
            <i class="bi bi-globe2 text-secondary" style="font-size: {{ (int) round($width * 0.65) }}px;"></i>
    @endswitch
</span>
