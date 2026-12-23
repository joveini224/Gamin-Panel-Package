@props([
    'name',
    'id' => null,
    'type' => 'text',
    'label' => null,
    'labelEn' => null,
    'value' => null,
    'placeholder' => null,
    'placeholderEn' => null,
    'icon' => null,
    'endIcon' => null,
    'ltr' => false,
    'dir' => null,
    'size' => null,
    'required' => false,
    'showRequiredIndicator' => false,
    'hint' => null,
    'hintEn' => null,
    'invalidFeedback' => null,
    'invalidFeedbackEn' => null,
    'wrapperClass' => 'mb-3',
    'labelClass' => null,
    'errorBag' => 'default',
    'preserveOld' => true,
    'autocomplete' => false,
])

@php
    $fieldId = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);
    $resolvedValue = ($preserveOld && $type !== 'password') ? old($errorKey, $value) : $value;
    $hasStartIcon = filled($icon);
    $hasEndElement = filled($endIcon) || isset($endAction);
    $sizeClass = match ($size) {
        'sm' => 'form-control-sm',
        'lg' => 'form-control-lg',
        default => null,
    };
    $resolvedDir = $dir ?? ($ltr ? 'ltr' : (string) config('locales.supported.'.app()->getLocale().'.dir', 'rtl'));
    $resolvedAutocomplete = match (true) {
        $autocomplete === true => 'on',
        is_string($autocomplete) && $autocomplete !== '' && $autocomplete !== 'off' => $autocomplete,
        $type === 'password' => 'new-password',
        default => 'off',
    };
@endphp

<div @class([$wrapperClass => filled($wrapperClass)])>
    @if ($label || isset($labelAction))
        <div @class(['d-flex align-items-center justify-content-between mb-1' => isset($labelAction)])>
            @if ($label)
                <label
                    for="{{ $fieldId }}"
                    @class([
                        'form-label fw-medium',
                        'mb-0' => isset($labelAction),
                        $labelClass,
                    ])
                    @if ($labelEn) data-fa="{{ $label }}" data-en="{{ $labelEn }}" @endif
                >{{ $label }}@if ($required && $showRequiredIndicator)<span class="text-danger ms-1">*</span>@endif</label>
            @endif

            @isset($labelAction)
                {{ $labelAction }}
            @endisset
        </div>
    @endif

    @if ($hasStartIcon || $hasEndElement)
        <div class="input-with-icon">
            @if ($hasStartIcon)
                <i class="bi {{ $icon }} input-icon-start"></i>
            @endif

            <input
                type="{{ $type }}"
                id="{{ $fieldId }}"
                name="{{ $name }}"
                dir="{{ $resolvedDir }}"
                autocomplete="{{ $resolvedAutocomplete }}"
                @if ($type !== 'password' && $resolvedValue !== null) value="{{ $resolvedValue }}" @endif
                @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                @if ($placeholder && $placeholderEn) data-placeholder-fa="{{ $placeholder }}" data-placeholder-en="{{ $placeholderEn }}" @endif
                @required($required)
                {{ $attributes->class([
                    'form-control',
                    $sizeClass,
                    'has-start-icon' => $hasStartIcon,
                    'has-end-icon' => $hasEndElement,
                    'ltr-inline' => $ltr,
                    'is-invalid' => $hasError,
                ]) }}
            />

            @isset($endAction)
                {{ $endAction }}
            @elseif ($endIcon)
                <i class="bi {{ $endIcon }} input-icon-end"></i>
            @endisset

            @if ($hasError || $invalidFeedback)
                <div class="invalid-feedback">
                    @if ($hasError)
                        {{ $errorMessage }}
                    @elseif ($invalidFeedback)
                        <span @if ($invalidFeedbackEn) data-fa="{{ $invalidFeedback }}" data-en="{{ $invalidFeedbackEn }}" @endif>{{ $invalidFeedback }}</span>
                    @endif
                </div>
            @endif
        </div>
    @else
        <input
            type="{{ $type }}"
            id="{{ $fieldId }}"
            name="{{ $name }}"
            dir="{{ $resolvedDir }}"
            autocomplete="{{ $resolvedAutocomplete }}"
            @if ($type !== 'password' && $resolvedValue !== null) value="{{ $resolvedValue }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($placeholder && $placeholderEn) data-placeholder-fa="{{ $placeholder }}" data-placeholder-en="{{ $placeholderEn }}" @endif
            @required($required)
            {{ $attributes->class([
                'form-control',
                $sizeClass,
                'ltr-inline' => $ltr,
                'is-invalid' => $hasError,
            ]) }}
        />

        @if ($hasError || $invalidFeedback)
            <div class="invalid-feedback">
                @if ($hasError)
                    {{ $errorMessage }}
                @elseif ($invalidFeedback)
                    <span @if ($invalidFeedbackEn) data-fa="{{ $invalidFeedback }}" data-en="{{ $invalidFeedbackEn }}" @endif>{{ $invalidFeedback }}</span>
                @endif
            </div>
        @endif
    @endif

    @if ($hint)
        <div class="form-text" @if ($hintEn) data-fa="{{ $hint }}" data-en="{{ $hintEn }}" @endif>{{ $hint }}</div>
    @endif
</div>
