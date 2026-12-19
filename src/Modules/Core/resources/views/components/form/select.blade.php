@props([
    'name',
    'id' => null,
    'label' => null,
    'labelEn' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'placeholderEn' => null,
    'multiple' => false,
    'enhanced' => false,
    'searchable' => true,
    'clearable' => false,
    'creatable' => false,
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

    $fieldId = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);

    $resolvedSelected = $preserveOld ? old($errorKey, $selected) : $selected;
    if ($resolvedSelected instanceof \Illuminate\Support\Collection) {
        $resolvedSelected = $resolvedSelected->all();
    }

    $rawSelectedValues = is_array($resolvedSelected)
        ? $resolvedSelected
        : ($resolvedSelected !== null && $resolvedSelected !== '' ? [$resolvedSelected] : []);

    $selectedValues = array_map(
        static function (mixed $val) use ($encodeOptionValue): string {
            if ($val instanceof \BackedEnum) {
                $val = $val->value;
            }

            return $encodeOptionValue((string) $val);
        },
        $rawSelectedValues,
    );

    $sizeClass = match ($size) {
        'sm' => 'form-select-sm',
        'lg' => 'form-select-lg',
        default => null,
    };
    $resolvedAutocomplete = match (true) {
        $autocomplete === true => 'on',
        is_string($autocomplete) && $autocomplete !== '' && $autocomplete !== 'off' => $autocomplete,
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

    <select
        id="{{ $fieldId }}"
        name="{{ $multiple && ! str_ends_with($name, '[]') ? $name.'[]' : $name }}"
        autocomplete="{{ $resolvedAutocomplete }}"
        @if ($multiple) multiple @endif
        @if ($enhanced) data-gamino-select="true" @endif
        @if ($enhanced && ! $searchable) data-searchable="false" @endif
        @if ($enhanced && $clearable) data-clearable="true" @endif
        @if ($enhanced && $creatable) data-creatable="true" @endif
        @if ($placeholder) data-placeholder="{{ $placeholder }}" @endif
        @if ($placeholder && $placeholderEn) data-placeholder-fa="{{ $placeholder }}" data-placeholder-en="{{ $placeholderEn }}" @endif
        @required($required)
        {{ $attributes->class([
            'form-select',
            $sizeClass,
            'is-invalid' => $hasError,
        ]) }}
    >
        @if ($placeholder && ! $multiple)
            <option value="">{{ $placeholder }}</option>
        @endif

        @if ($slot->isNotEmpty())
            {{ $slot }}
        @else
            @foreach ($optionItems as $optionValue => $optionConfig)
                @php
                    $isArrayConfig = is_array($optionConfig);
                    $optionLabel = $isArrayConfig ? ($optionConfig['label'] ?? $optionValue) : $optionConfig;
                    $optionLabelEn = $isArrayConfig ? ($optionConfig['en'] ?? null) : null;
                    $optionDisabled = $isArrayConfig && ! empty($optionConfig['disabled']);
                    $optionIcon = $isArrayConfig ? ($optionConfig['icon'] ?? null) : null;
                    $optionAvatar = $isArrayConfig ? ($optionConfig['avatar'] ?? null) : null;
                    $optionTone = $isArrayConfig ? ($optionConfig['tone'] ?? null) : null;
                    $optionDot = $isArrayConfig ? ($optionConfig['dot'] ?? null) : null;
                    $optionCode = $isArrayConfig ? ($optionConfig['code'] ?? null) : null;
                    $optionData = $isArrayConfig && is_array($optionConfig['data'] ?? null) ? $optionConfig['data'] : [];
                    $renderedOptionValue = $encodeOptionValue((string) $optionValue);
                @endphp
                <option
                    value="{{ $renderedOptionValue }}"
                    @selected(in_array($renderedOptionValue, $selectedValues, true))
                    @disabled($optionDisabled)
                    @if ($optionLabelEn) data-fa="{{ $optionLabel }}" data-en="{{ $optionLabelEn }}" @endif
                    @if ($optionIcon) data-icon="{{ $optionIcon }}" @endif
                    @if ($optionAvatar) data-avatar="{{ $optionAvatar }}" @endif
                    @if ($optionTone) data-tone="{{ $optionTone }}" @endif
                    @if ($optionDot) data-dot="{{ $optionDot }}" @endif
                    @if ($optionCode !== null) data-code="{{ $optionCode }}" @endif
                    @foreach ($optionData as $dataKey => $dataVal) data-{{ $dataKey }}="{{ $dataVal }}" @endforeach
                >{{ $optionLabel }}</option>
            @endforeach
        @endif
    </select>

    @if ($hasError || $invalidFeedback)
        <div class="invalid-feedback">
            @if ($hasError)
                {{ $errorMessage }}
            @elseif ($invalidFeedback)
                <span @if ($invalidFeedbackEn) data-fa="{{ $invalidFeedback }}" data-en="{{ $invalidFeedbackEn }}" @endif>{{ $invalidFeedback }}</span>
            @endif
        </div>
    @endif

    @if ($hint)
        <div class="form-text" @if ($hintEn) data-fa="{{ $hint }}" data-en="{{ $hintEn }}" @endif>{{ $hint }}</div>
    @endif
</div>
