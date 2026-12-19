@props([
    'variant' => 'info',
    'icon' => null,
    'title' => null,
    'titleEn' => null,
    'message' => null,
    'messageEn' => null,
    'dismissible' => false,
    'compact' => true,
    'hidden' => false,
])

@php
    $resolvedIcon = $icon === false
        ? null
        : ($icon ?? match ($variant) {
            'success' => 'bi-check-circle-fill',
            'danger' => 'bi-exclamation-triangle-fill',
            'warning' => 'bi-exclamation-circle-fill',
            default => 'bi-info-circle-fill',
        });
@endphp

<div
    role="alert"
    {{ $attributes->class([
        'alert',
        "alert-{$variant}",
        $hidden ? 'd-none' : 'd-flex',
        'align-items-center gap-2',
        'py-2 px-3 small' => $compact,
        'alert-dismissible fade show' => $dismissible,
    ]) }}
>
    @if ($resolvedIcon)
        <i class="bi {{ $resolvedIcon }} flex-shrink-0"></i>
    @endif

    <div class="flex-grow-1">
        @if ($title)
            <div class="fw-semibold" @if ($titleEn) data-fa="{{ $title }}" data-en="{{ $titleEn }}" @endif>{{ $title }}</div>
        @endif

        @if ($slot->isNotEmpty())
            {{ $slot }}
        @elseif ($message)
            <span @if ($messageEn) data-fa="{{ $message }}" data-en="{{ $messageEn }}" @endif>{{ $message }}</span>
        @endif
    </div>

    @if ($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('core::common.close') }}"></button>
    @endif
</div>
