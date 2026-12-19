@props([
    'name',
    'id' => null,
    'label' => null,
    'hint' => null,
    'value' => null,
    'previewUrl' => null,
    'fileName' => null,
    'accept' => '',
    'type' => '',
    'visibility' => 'public',
    'multiple' => false,
    'crop' => null,
    'cropAspectRatio' => null,
    'wrapperClass' => 'mb-3',
    'errorBag' => 'default',
])

@php
    $codec = app(\Gamino\Panel\Modules\Core\Services\ValueCodec::class);
    $fieldId = $id ?? str_replace(['[', ']', '.'], ['_', '', '_'], $name);
    $errorKey = trim(str_replace(['[', ']'], ['.', ''], $name), '.');
    $bag = isset($errors) ? $errors->getBag($errorBag) : null;
    $hasError = $bag?->has($errorKey) ?? false;
    $errorMessage = $bag?->first($errorKey);
    $resolvedValue = old($errorKey, $value);
    $hasSelection = filled($resolvedValue);

    if (is_array($resolvedValue)) {
        $renderedValue = implode(',', array_map(
            static fn (mixed $item): string => filled($item) ? $codec->ensureEncoded((string) $item, \Gamino\Panel\Modules\Media\Models\Media::class) : '',
            $resolvedValue,
        ));
    } elseif (is_string($resolvedValue) && str_contains($resolvedValue, ',')) {
        $renderedValue = implode(',', array_map(
            static fn (string $item): string => $item !== '' ? $codec->ensureEncoded($item, \Gamino\Panel\Modules\Media\Models\Media::class) : '',
            array_map('trim', explode(',', $resolvedValue)),
        ));
    } elseif (filled($resolvedValue)) {
        $renderedValue = $codec->ensureEncoded((string) $resolvedValue, \Gamino\Panel\Modules\Media\Models\Media::class);
    } else {
        $renderedValue = '';
    }

    $displayLabel = $fileName ?: ($hasSelection ? '#'.$renderedValue : __('media::media.picker_empty'));
@endphp

<div
    @class(['gamino-media-picker', $wrapperClass => filled($wrapperClass)])
    data-media-picker
    data-multiple="{{ $multiple ? 'true' : 'false' }}"
    data-type="{{ $type }}"
    data-visibility="{{ $visibility }}"
    data-accept="{{ $accept }}"
    data-crop="{{ is_bool($crop) ? ($crop ? 'true' : 'false') : '' }}"
    data-crop-aspect-ratio="{{ $cropAspectRatio ?? '' }}"
    data-empty-label="{{ __('media::media.picker_empty') }}"
>
    @if ($label)
        <label for="{{ $fieldId }}" class="form-label fw-medium">{{ $label }}</label>
    @endif

    <input
        type="hidden"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        value="{{ $renderedValue }}"
        data-media-picker-input
    />

    <div class="border rounded-3 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 bg-body-tertiary">
        <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 220px;" data-media-picker-preview>
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 border bg-body p-1 flex-shrink-0 overflow-hidden" style="width: 64px; height: 64px;" data-media-picker-thumb>
                @if ($previewUrl)
                    <img src="{{ $previewUrl }}" alt="{{ $displayLabel }}" class="w-100 h-100 object-fit-contain" />
                @else
                    <i class="bi bi-image fs-4 text-secondary"></i>
                @endif
            </div>

            <div class="overflow-hidden flex-grow-1">
                <div
                    @class(['small fw-medium text-truncate', 'text-muted' => ! $hasSelection])
                    data-media-picker-label
                >{{ $displayLabel }}</div>

                @if ($hint)
                    <div class="text-body-secondary mt-1" style="font-size: 0.76rem;">{{ $hint }}</div>
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <x-core::ui.button
                type="button"
                variant="outline-primary"
                size="sm"
                icon="bi-folder2-open"
                :label="__('media::media.picker_choose')"
                data-media-picker-open
            />
            <x-core::ui.button
                type="button"
                variant="outline-danger"
                size="sm"
                icon="bi-trash"
                data-media-picker-clear
                @class(['d-none' => ! $hasSelection])
                aria-label="{{ __('media::media.picker_clear') }}"
                title="{{ __('media::media.picker_clear') }}"
            />
        </div>
    </div>

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif
</div>
