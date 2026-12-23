@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'minHeight' => 320,
    'ltr' => false,
    'dir' => null,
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
    $resolvedValue = $preserveOld ? (string) old($errorKey, $value ?? '') : (string) ($value ?? '');
    $resolvedDir = $dir ?? ($ltr ? 'ltr' : (string) config('locales.supported.'.app()->getLocale().'.dir', 'rtl'));
    $numericHeight = is_numeric($minHeight) ? (int) $minHeight : (int) preg_replace('/[^0-9]/', '', (string) $minHeight);
    if ($numericHeight < 180) {
        $numericHeight = 320;
    }
@endphp

<div @class(['gamino-richtext-wrapper', $wrapperClass => filled($wrapperClass)])>
    @if ($label)
        <label for="{{ $fieldId }}" class="form-label fw-medium">
            {{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif
        </label>
    @endif

    <textarea
        id="{{ $fieldId }}"
        name="{{ $name }}"
        rows="8"
        dir="{{ $resolvedDir }}"
        data-rich-text="suneditor"
        data-rt-dir="{{ $resolvedDir }}"
        data-rt-height="{{ $numericHeight }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @required($required)
        {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
