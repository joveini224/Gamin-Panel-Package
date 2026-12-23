@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'placeholder' => null,
    'ltr' => false,
    'dir' => null,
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
    $rawValue = $preserveOld ? old($errorKey, $value) : $value;

    if (is_array($rawValue)) {
        $tags = array_values(array_filter(array_map('trim', $rawValue), static fn (string $v): bool => $v !== ''));
    } elseif (is_string($rawValue) && trim($rawValue) !== '') {
        $decoded = json_decode($rawValue, true);
        if (is_array($decoded)) {
            $tags = array_values(array_filter(array_map('trim', $decoded), static fn (string $v): bool => $v !== ''));
        } else {
            $tags = array_values(array_filter(array_map('trim', explode(',', $rawValue)), static fn (string $v): bool => $v !== ''));
        }
    } else {
        $tags = [];
    }

    $csvValue = implode(',', $tags);
    $resolvedDir = $dir ?? ($ltr ? 'ltr' : (string) config('locales.supported.'.app()->getLocale().'.dir', 'rtl'));
@endphp

<div @class([$wrapperClass => filled($wrapperClass)]) data-tags-widget>
    @if ($label)
        <label for="{{ $fieldId }}_entry" class="form-label fw-medium">{{ $label }}</label>
    @endif

    <input type="hidden" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $csvValue }}" data-tags-hidden />

    <div @class(['gamino-tags-box form-control d-flex flex-wrap align-items-center gap-1', 'is-invalid' => $hasError]) dir="{{ $resolvedDir }}" data-tags-box>
        <div class="d-flex flex-wrap gap-1" data-tags-list>
            @foreach ($tags as $tag)
                <span class="badge text-bg-primary d-inline-flex align-items-center gap-1 gamino-tag-chip" data-tag-value="{{ $tag }}">
                    <span>{{ $tag }}</span>
                    <button type="button" class="btn-close btn-close-white" style="font-size: 0.55rem;" aria-label="{{ __('core::common.remove') }}" data-tag-remove></button>
                </span>
            @endforeach
        </div>

        <input
            type="text"
            id="{{ $fieldId }}_entry"
            dir="{{ $resolvedDir }}"
            class="border-0 bg-transparent flex-grow-1 gamino-tags-entry"
            style="outline: none; min-width: 120px;"
            placeholder="{{ $placeholder ?? __('core::common.tags_placeholder') }}"
            autocomplete="off"
            data-tags-entry
        />
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
