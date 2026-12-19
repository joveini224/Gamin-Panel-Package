@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => 'bi-house',
    'required' => false,
    'hint' => null,
    'wrapperClass' => 'mb-3',
    'labelClass' => null,
    'errorBag' => 'default',
    'preserveOld' => true,
])

@php
    $fieldId = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);
    $resolvedValue = $preserveOld ? old($errorKey, $value) : $value;
@endphp

<div @class([$wrapperClass => filled($wrapperClass)]) data-icon-picker>
    @if ($label)
        <label
            for="{{ $fieldId }}"
            @class(['form-label fw-medium', $labelClass])
        >{{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif</label>
    @endif

    <div class="input-group gamino-icon-picker-group">
        <button
            type="button"
            class="btn btn-light-subtle-border gamino-icon-picker-preview"
            data-icon-picker-open
            title="{{ __('core::common.pick_icon') }}"
            aria-label="{{ __('core::common.pick_icon') }}"
        >
            <i class="bi {{ filled($resolvedValue) ? $resolvedValue : 'bi-emoji-smile opacity-50' }}" data-icon-picker-preview-icon></i>
        </button>

        <input
            type="text"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            placeholder="{{ $placeholder }}"
            dir="ltr"
            autocomplete="off"
            data-icon-picker-input
            @required($required)
            {{ $attributes->class(['form-control ltr-inline', 'is-invalid' => $hasError]) }}
        />

        <button
            type="button"
            class="btn btn-light-subtle-border gamino-icon-picker-clear {{ filled($resolvedValue) ? '' : 'd-none' }}"
            data-icon-picker-clear
            title="{{ __('core::common.clear') }}"
            aria-label="{{ __('core::common.clear') }}"
        >
            <i class="bi bi-x-lg"></i>
        </button>

        <button
            type="button"
            class="btn btn-light-subtle-border"
            data-icon-picker-open
            title="{{ __('core::common.pick_icon') }}"
        >
            <i class="bi bi-grid-3x3-gap"></i>
        </button>
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
