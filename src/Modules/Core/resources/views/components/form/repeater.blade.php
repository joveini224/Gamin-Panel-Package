@props([
    'name',
    'label' => null,
    'hint' => null,
    'addLabel' => null,
    'items' => [],
    'wrapperClass' => 'mb-3',
])

@php
    $resolvedItems = is_array($items) ? array_values($items) : [];
    $startIndex = count($resolvedItems);
@endphp

<div @class(['gamino-repeater', $wrapperClass => filled($wrapperClass)]) data-repeater data-repeater-next-index="{{ $startIndex }}">
    @if ($label)
        <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label fw-medium mb-0">{{ $label }}</label>
            <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" data-repeater-add>
                <i class="bi bi-plus-lg"></i>
                <span>{{ $addLabel ?? __('core::common.add_item') }}</span>
            </button>
        </div>
    @endif

    <div class="d-flex flex-column gap-2" data-repeater-list>
        {{ $slot }}
    </div>

    @if (! $label)
        <div class="mt-2">
            <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" data-repeater-add>
                <i class="bi bi-plus-lg"></i>
                <span>{{ $addLabel ?? __('core::common.add_item') }}</span>
            </button>
        </div>
    @endif

    @isset($template)
        <template data-repeater-template>
            <div class="gamino-repeater-item border rounded-3 p-3 bg-body-tertiary position-relative" data-repeater-item>
                <div class="d-flex justify-content-end gap-1 mb-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-repeater-up title="Up"><i class="bi bi-arrow-up"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-repeater-down title="Down"><i class="bi bi-arrow-down"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" data-repeater-remove title="{{ __('core::common.remove') }}"><i class="bi bi-trash"></i></button>
                </div>
                {{ $template }}
            </div>
        </template>
    @endisset

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
