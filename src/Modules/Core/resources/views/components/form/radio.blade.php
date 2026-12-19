@props([
    'name',
    'id' => null,
    'label' => null,
    'labelEn' => null,
    'options' => [],
    'selected' => null,
    'inline' => false,
    'required' => false,
    'showRequiredIndicator' => false,
    'hint' => null,
    'hintEn' => null,
    'wrapperClass' => 'mb-3',
    'labelClass' => null,
    'errorBag' => 'default',
    'preserveOld' => true,
    'encode' => null,
    'encodeContext' => null,
])

@php
    $codec = app(\Gamino\Panel\Modules\Core\Services\ValueCodec::class);
    $isSelectOptions = $options instanceof \Gamino\Panel\Modules\Core\Support\SelectOptions;
    $resolvedContext = $encodeContext ?? ($isSelectOptions ? $options->context() : null);
    $encodeMode = match (true) {
        ! $codec->isEnabled() => 'off',
        $encode === false => 'off',
        $encode === true => 'all',
        $isSelectOptions => $options->shouldEncode() ? 'all' : 'off',
        filled($resolvedContext) => 'all',
        default => 'auto',
    };
    $optionItems = $isSelectOptions ? $options->items() : $options;

    $encodeOptionValue = static function (string $strVal) use ($encodeMode, $codec, $resolvedContext): string {
        if ($strVal === '' || $encodeMode === 'off') {
            return $strVal;
        }

        if ($encodeMode === 'all' || $codec->isCanonicalInteger($strVal) || $codec->isEncoded($strVal, $resolvedContext)) {
            return $codec->ensureEncoded($strVal, $resolvedContext);
        }

        return $strVal;
    };

    $fieldIdPrefix = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);

    $resolvedSelected = $preserveOld ? old($errorKey, $selected) : $selected;
    if ($resolvedSelected instanceof \BackedEnum) {
        $resolvedSelected = $resolvedSelected->value;
    }

    $selectedValue = $resolvedSelected !== null && $resolvedSelected !== ''
        ? $encodeOptionValue((string) $resolvedSelected)
        : null;
@endphp

<div @class([$wrapperClass => filled($wrapperClass)])>
    @if ($label)
        <label
            @class(['form-label fw-medium d-block', $labelClass])
            @if ($labelEn) data-fa="{{ $label }}" data-en="{{ $labelEn }}" @endif
        >{{ $label }}@if ($required && $showRequiredIndicator)<span class="text-danger ms-1">*</span>@endif</label>
    @endif

    <div @class(['d-flex flex-wrap gap-3' => $inline, 'd-flex flex-column gap-2' => ! $inline])>
        @foreach ($optionItems as $optionValue => $optionConfig)
            @php
                $isArrayConfig = is_array($optionConfig);
                $optionLabel = $isArrayConfig ? ($optionConfig['label'] ?? $optionValue) : $optionConfig;
                $optionLabelEn = $isArrayConfig ? ($optionConfig['en'] ?? null) : null;
                $optionDisabled = $isArrayConfig && ! empty($optionConfig['disabled']);
                $optionCode = $isArrayConfig ? ($optionConfig['code'] ?? null) : null;
                $optionData = $isArrayConfig && is_array($optionConfig['data'] ?? null) ? $optionConfig['data'] : [];
                $renderedOptionValue = $encodeOptionValue((string) $optionValue);
                $itemId = $fieldIdPrefix.'_'.$loop->index;
            @endphp
            <div @class(['form-check', 'form-check-inline' => $inline])>
                <input
                    type="radio"
                    id="{{ $itemId }}"
                    name="{{ $name }}"
                    value="{{ $renderedOptionValue }}"
                    @checked($selectedValue !== null && $renderedOptionValue === $selectedValue)
                    @disabled($optionDisabled)
                    @required($required)
                    @if ($optionCode !== null) data-code="{{ $optionCode }}" @endif
                    @foreach ($optionData as $dataKey => $dataVal) data-{{ $dataKey }}="{{ $dataVal }}" @endforeach
                    {{ $attributes->class([
                        'form-check-input',
                        'is-invalid' => $hasError,
                    ]) }}
                />
                <label
                    for="{{ $itemId }}"
                    class="form-check-label"
                    @if ($optionLabelEn) data-fa="{{ $optionLabel }}" data-en="{{ $optionLabelEn }}" @endif
                >{{ $optionLabel }}</label>
            </div>
        @endforeach
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text" @if ($hintEn) data-fa="{{ $hint }}" data-en="{{ $hintEn }}" @endif>{{ $hint }}</div>
    @endif
</div>
