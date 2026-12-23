@props([
    'name',
    'id' => null,
    'label' => null,
    'hint' => null,
    'checked' => false,
    'value' => '1',
    'uncheckedValue' => '0',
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
    $isChecked = $preserveOld ? filter_var(old($errorKey, $checked), FILTER_VALIDATE_BOOLEAN) : (bool) $checked;
@endphp

<div @class([$wrapperClass => filled($wrapperClass)])>
    @if ($uncheckedValue !== null)
        <input type="hidden" name="{{ $name }}" value="{{ $uncheckedValue }}" />
    @endif

    <div class="form-check form-switch">
        <input
            type="checkbox"
            role="switch"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($isChecked)
            {{ $attributes->class(['form-check-input', 'is-invalid' => $hasError]) }}
        />

        @if ($label || $slot->isNotEmpty())
            <label for="{{ $fieldId }}" class="form-check-label fw-medium">
                {{ $slot->isNotEmpty() ? $slot : $label }}
            </label>
        @endif
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
