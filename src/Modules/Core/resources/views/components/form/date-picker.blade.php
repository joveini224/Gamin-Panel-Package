@props([
    'name',
    'id' => null,
    'label' => null,
    'value' => null,
    'mode' => 'date', // 'date' | 'datetime' | 'time'
    'calendar' => null, // 'jalali' | 'gregorian' | null (auto from locale)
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

    $resolvedCalendar = $calendar ?? \Gamino\Panel\Support\Panel::calendarForLocale();
    $isDateTime = in_array($mode, ['datetime', 'datetime-local'], true);
    $isTime = $mode === 'time';
    $useJalali = $resolvedCalendar === 'jalali' && ! $isTime;

    $rawValue = $preserveOld ? old($errorKey, $value) : $value;
    $carbonVal = null;
    if ($rawValue instanceof \DateTimeInterface) {
        $carbonVal = \Illuminate\Support\Carbon::instance($rawValue);
    } elseif (is_string($rawValue) && trim($rawValue) !== '') {
        $carbonVal = \Gamino\Panel\Modules\Core\Support\JalaliDate::parseToCarbon($rawValue);
    }

    $gregorianValue = $carbonVal
        ? match (true) {
            $isDateTime => $carbonVal->format('Y-m-d\TH:i'),
            $isTime => $carbonVal->format('H:i'),
            default => $carbonVal->format('Y-m-d'),
        }
        : (is_string($rawValue) ? $rawValue : '');

    $jalaliDisplay = $carbonVal
        ? \Gamino\Panel\Modules\Core\Support\JalaliDate::format($carbonVal, $isDateTime)
        : '';

    $inputType = match (true) {
        $isDateTime => 'datetime-local',
        $isTime => 'time',
        default => 'date',
    };
@endphp

<div @class([$wrapperClass => filled($wrapperClass)]) @if ($useJalali) data-jalali-picker data-jalali-mode="{{ $isDateTime ? 'datetime' : 'date' }}" @endif>
    @if ($label)
        <label for="{{ $fieldId }}{{ $useJalali ? '_display' : '' }}" class="form-label fw-medium">
            {{ $label }}@if ($required)<span class="text-danger ms-1">*</span>@endif
        </label>
    @endif

    @if ($useJalali)
        <input type="hidden" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $gregorianValue }}" data-jalali-hidden />

        <div class="input-group" dir="ltr">
            <span class="input-group-text">
                <i class="bi bi-calendar3"></i>
            </span>

            <input
                type="text"
                id="{{ $fieldId }}_display"
                value="{{ $jalaliDisplay }}"
                placeholder="{{ $isDateTime ? '1405/09/29 14:30' : '1405/09/29' }}"
                autocomplete="off"
                data-jdp
                @if ($isDateTime) data-jdp-time @endif
                data-jalali-display
                @required($required)
                {{ $attributes->class(['form-control ltr-inline', 'is-invalid' => $hasError]) }}
            />

            <button type="button" class="btn btn-outline-secondary" data-jalali-clear title="{{ __('core::common.clear') }}">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
    @else
        <div class="input-group" dir="ltr">
            <span class="input-group-text">
                <i class="bi {{ $isTime ? 'bi-clock' : 'bi-calendar3' }}"></i>
            </span>

            <input
                type="{{ $inputType }}"
                id="{{ $fieldId }}"
                name="{{ $name }}"
                value="{{ $gregorianValue }}"
                @required($required)
                {{ $attributes->class(['form-control ltr-inline', 'is-invalid' => $hasError]) }}
            />
        </div>
    @endif

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif

    @if ($hint)
        <div class="form-text">{{ $hint }}</div>
    @endif
</div>
