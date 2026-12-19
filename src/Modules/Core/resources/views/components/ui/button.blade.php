@props([
    'type' => 'button',
    'variant' => 'primary',
    'size' => null,
    'icon' => null,
    'endIcon' => null,
    'iconFlip' => false,
    'block' => false,
    'href' => null,
    'label' => null,
    'labelEn' => null,
])

@php
    $sizeClass = match ($size) {
        'sm' => 'btn-sm',
        'lg' => 'btn-lg',
        default => null,
    };
    $classes = $attributes->class([
        'btn',
        "btn-{$variant}",
        $sizeClass,
        'w-100' => $block,
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $classes }}>
        @if ($icon)
            <i @class(['bi', $icon, 'rtl-flip' => $iconFlip])></i>
        @endif
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @elseif ($label)
            <span @if ($labelEn) data-fa="{{ $label }}" data-en="{{ $labelEn }}" @endif>{{ $label }}</span>
        @endif
        @if ($endIcon)
            <i @class(['bi', $endIcon, 'rtl-flip' => $iconFlip])></i>
        @endif
    </a>
@else
    <button type="{{ $type }}" {{ $classes }}>
        @if ($icon)
            <i @class(['bi', $icon, 'rtl-flip' => $iconFlip])></i>
        @endif
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @elseif ($label)
            <span @if ($labelEn) data-fa="{{ $label }}" data-en="{{ $labelEn }}" @endif>{{ $label }}</span>
        @endif
        @if ($endIcon)
            <i @class(['bi', $endIcon, 'rtl-flip' => $iconFlip])></i>
        @endif
    </button>
@endif
