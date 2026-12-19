@props([
    'name' => null,
    'initials' => null,
    'src' => null,
    'alt' => null,
    'size' => 'md',
    'tone' => 'primary',
    'rounded' => false,
    'status' => null,
    'fallback' => null,
])

@php
    $resolvedInitials = $initials;

    if ($resolvedInitials === null && filled($name)) {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $resolvedInitials = collect($parts)
            ->take(2)
            ->map(fn (string $part): string => mb_substr($part, 0, 1))
            ->implode('‌');
    }

    $resolvedFallback = $fallback ?? __('core::common.avatar_fallback');
    $resolvedInitials = filled($resolvedInitials) ? $resolvedInitials : $resolvedFallback;
@endphp

<span {{ $attributes->class([
    'avatar',
    "avatar-{$size}",
    "tone-{$tone}",
    'avatar-rounded' => $rounded,
]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt ?? $name ?? '' }}" />
    @else
        {{ $resolvedInitials }}
    @endif

    @if ($status)
        <span class="avatar-status {{ $status }}"></span>
    @endif
</span>
