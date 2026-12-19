@props([
    'name',
    'id' => null,
    'label' => null,
    'labelEn' => null,
    'value' => '1',
    'checked' => false,
    'switch' => false,
    'inline' => false,
    'wrapperClass' => null,
    'labelClass' => 'small text-body-secondary',
    'errorBag' => 'default',
    'preserveOld' => true,
    'encode' => null,
    'encodeContext' => null,
    'code' => null,
])

@php
    $codec = app(\Gamino\Panel\Modules\Core\Services\ValueCodec::class);
    $isArrayInput = str_ends_with($name, '[]');
    $rawValue = $value instanceof \BackedEnum ? (string) $value->value : (string) $value;
    $shouldEncode = match (true) {
        ! $codec->isEnabled() => false,
        $encode === false => false,
        $encode === true => true,
        filled($encodeContext) => true,
        default => $isArrayInput && ($codec->isCanonicalInteger($rawValue) || $codec->isEncoded($rawValue, $encodeContext)),
    };
    $renderedValue = $shouldEncode && $rawValue !== ''
        ? $codec->ensureEncoded($rawValue, $encodeContext)
        : $rawValue;

    $fieldId = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);

    if ($isArrayInput && $preserveOld && is_array(old($errorKey))) {
        $oldValues = array_map(
            static function (mixed $val) use ($shouldEncode, $codec, $encodeContext): string {
                if ($val instanceof \BackedEnum) {
                    $val = $val->value;
                }

                $strVal = (string) $val;

                return $shouldEncode && $strVal !== ''
                    ? $codec->ensureEncoded($strVal, $encodeContext)
                    : $strVal;
            },
            old($errorKey),
        );
        $isChecked = in_array($renderedValue, $oldValues, true);
    } else {
        $isChecked = $preserveOld && ! $isArrayInput ? (bool) old($errorKey, $checked) : (bool) $checked;
    }
@endphp

<div @class([
    'form-check',
    'form-switch' => $switch,
    'form-check-inline' => $inline,
    $wrapperClass,
])>
    <input
        type="checkbox"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        value="{{ $renderedValue }}"
        @checked($isChecked)
        @if ($code !== null) data-code="{{ $code }}" @endif
        {{ $attributes->class([
            'form-check-input',
            'is-invalid' => $hasError,
        ]) }}
    />

    @if ($label || $slot->isNotEmpty())
        <label
            for="{{ $fieldId }}"
            @class(['form-check-label', $labelClass])
            @if ($label && $labelEn) data-fa="{{ $label }}" data-en="{{ $labelEn }}" @endif
        >{{ $slot->isNotEmpty() ? $slot : $label }}</label>
    @endif

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif
</div>
