@props([
    'variant' => 'primary',
    'appearance' => 'subtle',
    'pill' => true,
    'icon' => null,
    'dot' => false,
    'ltr' => false,
    'text' => null,
    'textEn' => null,
])

@php
    $toneClass = match ($appearance) {
        'solid' => "text-bg-{$variant}",
        'soft' => "badge-soft tone-{$variant}",
        'outline' => "badge-outline tone-{$variant}",
        default => "bg-{$variant}-subtle text-{$variant}-emphasis",
    };
@endphp

<span {{ $attributes->class([
    'badge fw-medium',
    $toneClass,
    'rounded-pill' => $pill,
    'ltr-inline' => $ltr,
]) }}>
    @if ($dot)
        <span class="badge-dot me-1"></span>
    @endif
    @if ($icon)
        <i class="bi {{ $icon }} me-1"></i>
    @endif
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif ($text !== null)
        <span @if ($textEn) data-fa="{{ $text }}" data-en="{{ $textEn }}" @endif>{{ $text }}</span>
    @endif
</span>
