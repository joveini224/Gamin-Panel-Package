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
    'allowUrl' => true,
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
    $isDirectUrl = ! $multiple && is_string($resolvedValue) && (str_starts_with($resolvedValue, 'http://') || str_starts_with($resolvedValue, 'https://') || str_starts_with($resolvedValue, '/'));

    $initialGalleryItems = [];

    if ($multiple) {
        $rawList = is_array($resolvedValue)
            ? $resolvedValue
            : (is_string($resolvedValue) ? array_map('trim', explode(',', $resolvedValue)) : []);
        $rawList = array_values(array_filter($rawList, static fn ($v): bool => filled($v)));

        $numericIds = [];
        $encodedIds = [];
        foreach ($rawList as $rawItem) {
            $strVal = (string) $rawItem;
            $decoded = is_numeric($strVal)
                ? (int) $strVal
                : $codec->decodeInt($strVal, \Gamino\Panel\Modules\Media\Models\Media::class);
            if ($decoded !== null && $decoded > 0) {
                $numericIds[] = $decoded;
                $encodedIds[] = $codec->ensureEncoded((string) $decoded, \Gamino\Panel\Modules\Media\Models\Media::class);
            }
        }

        if ($numericIds !== []) {
            $mediaById = \Gamino\Panel\Modules\Media\Models\Media::query()
                ->whereIn('id', $numericIds)
                ->get()
                ->keyBy('id');

            foreach ($numericIds as $idx => $numId) {
                $m = $mediaById->get($numId);
                if ($m !== null) {
                    $initialGalleryItems[] = [
                        'id' => $encodedIds[$idx],
                        'original_name' => $m->original_name,
                        'is_image' => $m->isImage(),
                        'url' => $m->url(),
                        'thumb_url' => $m->isImage() ? ($m->hasVariant('thumb') ? $m->url('thumb') : $m->url()) : null,
                    ];
                }
            }
        }

        $renderedValue = implode(',', array_column($initialGalleryItems, 'id'));
        $hasSelection = $initialGalleryItems !== [];
    } elseif ($isDirectUrl) {
        $renderedValue = $resolvedValue;
        $previewUrl = $previewUrl ?: $resolvedValue;
        $fileName = $fileName ?: basename((string) parse_url($resolvedValue, PHP_URL_PATH)) ?: $resolvedValue;
    } elseif (filled($resolvedValue)) {
        $renderedValue = $codec->ensureEncoded((string) $resolvedValue, \Gamino\Panel\Modules\Media\Models\Media::class);
    } else {
        $renderedValue = '';
    }

    $displayLabel = $fileName ?: ($hasSelection ? '#'.$renderedValue : __('media::media.picker_empty'));
    $canUseUrl = (bool) $allowUrl && ! $multiple;
    $isFa = app()->getLocale() === 'fa';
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
    @if ($multiple)
        data-initial-items='@json($initialGalleryItems)'
    @endif
>
    @if ($label)
        <div class="d-flex align-items-center justify-content-between mb-1">
            <label for="{{ $fieldId }}" class="form-label fw-medium mb-0">{{ $label }}</label>
            @if ($multiple)
                <span class="badge bg-primary-subtle text-primary rounded-pill {{ $hasSelection ? '' : 'd-none' }}" data-media-picker-count>
                    {{ count($initialGalleryItems) }}
                </span>
            @endif
        </div>
    @endif

    <input
        type="hidden"
        id="{{ $fieldId }}"
        name="{{ $name }}"
        value="{{ $renderedValue }}"
        data-media-picker-input
    />

    @if ($multiple)
        <div class="border rounded-3 p-3 bg-body-tertiary">
            <div class="row g-2 mb-3 {{ $hasSelection ? '' : 'd-none' }}" data-media-picker-gallery>
                @foreach ($initialGalleryItems as $gItem)
                    <div class="col-4" data-gallery-tile="{{ $gItem['id'] }}">
                        <div class="position-relative border rounded-2 bg-body overflow-hidden" style="aspect-ratio: 1 / 1;" title="{{ $gItem['original_name'] }}">
                            @if ($gItem['is_image'])
                                <img src="{{ $gItem['thumb_url'] ?: $gItem['url'] }}" alt="{{ $gItem['original_name'] }}" class="w-100 h-100 object-fit-cover" />
                            @else
                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-secondary">
                                    <i class="bi bi-file-earmark fs-4"></i>
                                </div>
                            @endif
                            <button
                                type="button"
                                class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1 p-0 d-inline-flex align-items-center justify-content-center rounded-circle shadow-sm"
                                style="width: 22px; height: 22px; font-size: 0.7rem;"
                                data-gallery-remove="{{ $gItem['id'] }}"
                                aria-label="{{ __('core::common.remove') }}"
                            >
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center py-3 text-muted small {{ $hasSelection ? 'd-none' : '' }}" data-media-picker-empty>
                <i class="bi bi-images fs-3 d-block mb-1 opacity-50"></i>
                <span>{{ __('media::media.picker_empty') }}</span>
            </div>

            <div class="d-flex align-items-center justify-content-between gap-2 pt-2 border-top">
                <x-core::ui.button
                    type="button"
                    variant="outline-primary"
                    size="sm"
                    icon="bi-plus-lg"
                    :label="$isFa ? 'افزودن از فایل منیجر' : 'Add from File Manager'"
                    data-media-picker-open
                />
                <x-core::ui.button
                    type="button"
                    variant="outline-danger"
                    size="sm"
                    icon="bi-trash"
                    data-media-picker-clear
                    @class(['d-none' => ! $hasSelection])
                    :label="$isFa ? 'حذف همه' : 'Clear All'"
                />
            </div>

            @if ($hint)
                <div class="text-body-secondary mt-2" style="font-size: 0.76rem;">{{ $hint }}</div>
            @endif
        </div>
    @else
        <div class="border rounded-3 p-3 bg-body-tertiary">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3 flex-grow-1" style="min-width: 180px;" data-media-picker-preview>
                    <div class="d-inline-flex align-items-center justify-content-center rounded-3 border bg-body p-1 flex-shrink-0 overflow-hidden" style="width: 56px; height: 56px;" data-media-picker-thumb>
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

                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                    <x-core::ui.button
                        type="button"
                        variant="outline-primary"
                        size="sm"
                        icon="bi-folder2-open"
                        :label="__('media::media.picker_choose')"
                        data-media-picker-open
                    />
                    @if ($canUseUrl)
                        <x-core::ui.button
                            type="button"
                            variant="outline-secondary"
                            size="sm"
                            icon="bi-link-45deg"
                            data-media-picker-url-toggle
                            :title="$isFa ? 'انتخاب از لینک' : 'Use direct URL'"
                        />
                    @endif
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

            @if ($canUseUrl)
                <div @class(['mt-2 pt-2 border-top', 'd-none' => ! $isDirectUrl]) data-media-picker-url-box>
                    <div class="input-group input-group-sm" dir="ltr">
                        <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                        <input
                            type="url"
                            class="form-control ltr-inline"
                            placeholder="https://example.com/image.jpg"
                            value="{{ $isDirectUrl ? $renderedValue : '' }}"
                            data-media-picker-url-input
                        />
                    </div>
                </div>
            @endif
        </div>
    @endif

    @if ($hasError)
        <div class="invalid-feedback d-block">{{ $errorMessage }}</div>
    @endif
</div>
