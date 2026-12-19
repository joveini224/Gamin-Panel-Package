@props([
    'title',
    'titleEn' => null,
    'value' => null,
    'valueEn' => null,
    'valueLtr' => false,
    'icon' => null,
    'variant' => 'primary',
    'badge' => null,
    'badgeEn' => null,
    'badgeVariant' => null,
    'badgeLtr' => false,
    'badgeIcon' => null,
    'href' => null,
    'hover' => false,
])

@php
    $iconToneClass = match ($variant) {
        'success' => 'bg-success-subtle text-success',
        'info' => 'bg-info-subtle text-info',
        'warning' => 'bg-warning-subtle text-warning-emphasis',
        'danger' => 'bg-danger-subtle text-danger',
        'secondary' => 'bg-secondary-subtle text-secondary',
        default => 'bg-primary-subtle text-primary',
    };
    $resolvedBadgeVariant = $badgeVariant ?? $variant;
@endphp

@if ($href)
    <a href="{{ $href }}" class="text-decoration-none text-reset d-block h-100">
@endif

<div {{ $attributes->class(['card h-100', 'card-hover' => $hover || filled($href)]) }} data-component="stat-card">
    <div class="card-body d-flex align-items-center justify-content-between gap-3">
        <div>
            <div class="text-body-secondary small fw-medium mb-1" @if ($titleEn) data-fa="{{ $title }}" data-en="{{ $titleEn }}" @endif>{{ $title }}</div>

            @if ($value !== null)
                <div @class(['fs-4 fw-bold mb-1', 'ltr-inline' => $valueLtr]) @if ($valueEn) data-fa="{{ $value }}" data-en="{{ $valueEn }}" @endif>{{ $value }}</div>
            @endif

            @if ($badge !== null)
                <x-core::ui.badge
                    :variant="$resolvedBadgeVariant"
                    :text="$badge"
                    :text-en="$badgeEn"
                    :ltr="$badgeLtr"
                    :icon="$badgeIcon"
                />
            @endif

            @if ($slot->isNotEmpty())
                <div class="mt-2">
                    {{ $slot }}
                </div>
            @endif
        </div>

        @if ($icon)
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 {{ $iconToneClass }} fs-4 bs-icon-box flex-shrink-0">
                <i class="bi {{ $icon }}"></i>
            </div>
        @endif
    </div>
</div>

@if ($href)
    </a>
@endif
