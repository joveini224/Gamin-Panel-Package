@props([
    'name' => 'slug',
    'id' => null,
    'label' => null,
    'value' => null,
    'source' => null,
    'prefix' => null,
    'placeholder' => 'my-slug-url',
    'required' => false,
    'hint' => null,
    'wrapperClass' => 'mb-3',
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

<div @class([$wrapperClass => filled($wrapperClass)]) data-slug-wrapper>
    @if ($label)
        <label for="{{ $fieldId }}" class="form-label fw-medium">
            {{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif
        </label>
    @endif

    <div class="input-group" dir="ltr">
        @if ($prefix)
            <span class="input-group-text text-muted small">{{ $prefix }}</span>
        @endif

        <input
            type="text"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            value="{{ $resolvedValue }}"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            @required($required)
            @if ($source) data-slug-source="{{ $source }}" @endif
            data-slug-input
            {{ $attributes->class(['form-control ltr-inline', 'is-invalid' => $hasError]) }}
        />

        @if ($source)
            <button
                type="button"
                class="btn btn-outline-secondary"
                data-slug-generate
                title="{{ __('core::common.generate_slug') }}"
            >
                <i class="bi bi-arrow-repeat"></i>
            </button>
        @endif
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
