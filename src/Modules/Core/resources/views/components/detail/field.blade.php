@props([
    'label',
    'value' => null,
    'type' => 'text',
    'variant' => 'primary',
    'colors' => [],
    'labels' => [],
    'ltr' => false,
    'copyable' => false,
    'fallback' => '—',
    'avatarName' => null,
    'col' => 'col-12 col-md-6',
    'dateFormat' => 'Y-m-d H:i',
])

<div {{ $attributes->class([$col]) }}>
    <div class="border rounded-3 p-3 h-100 bg-body-tertiary bg-opacity-50">
        <div class="text-body-secondary small mb-1 fw-medium">{{ $label }}</div>

        @if ($type === 'avatar')
            <div class="d-flex align-items-center gap-3 mt-1">
                <x-core::ui.avatar
                    :name="$avatarName ?? (string) $fallback"
                    :src="is_string($value) && $value !== '' ? $value : null"
                    size="lg"
                    tone="primary"
                />
                @if ($avatarName)
                    <span class="fw-semibold">{{ $avatarName }}</span>
                @endif
            </div>
        @elseif ($type === 'image')
            @if (is_string($value) && $value !== '')
                <a href="{{ $value }}" target="_blank" class="d-inline-block mt-1">
                    <img src="{{ $value }}" alt="{{ $label }}" class="rounded-3 border object-fit-cover" style="max-width: 180px; max-height: 130px;" />
                </a>
            @else
                <div class="text-muted small">{{ $fallback }}</div>
            @endif
        @elseif ($type === 'badge')
            @php
                $key = (string) ($value ?? '');
                $resolvedColor = $colors[$key] ?? $variant;
                $resolvedText = $labels[$key] ?? ($key !== '' ? $key : $fallback);
            @endphp
            <div class="mt-1">
                <x-core::ui.badge :variant="$resolvedColor" :text="(string) $resolvedText" />
            </div>
        @elseif ($type === 'badges')
            @php
                $items = is_iterable($value) ? collect($value)->all() : ($value !== null && $value !== '' ? [$value] : []);
            @endphp
            @if ($items !== [])
                <div class="d-flex flex-wrap gap-1 mt-1">
                    @foreach ($items as $item)
                        @php
                            $bKey = (string) $item;
                            $bColor = $colors[$bKey] ?? $variant;
                            $bLabel = $labels[$bKey] ?? $bKey;
                        @endphp
                        <x-core::ui.badge :variant="$bColor" :text="$bLabel" />
                    @endforeach
                </div>
            @else
                <div class="text-muted small">{{ $fallback }}</div>
            @endif
        @elseif ($type === 'boolean')
            <div class="mt-1">
                <x-core::ui.badge
                    :variant="$value ? 'success' : 'secondary'"
                    :text="$value ? __('core::datatable.yes') : __('core::datatable.no')"
                />
            </div>
        @elseif ($type === 'description')
            <div class="small lh-lg text-body" style="white-space: pre-line;">{{ filled($value) ? $value : $fallback }}</div>
        @elseif ($type === 'date')
            @php
                $formattedDate = $value instanceof \DateTimeInterface
                    ? $value->format($dateFormat)
                    : (filled($value) ? (string) $value : $fallback);
            @endphp
            <div class="fw-medium small ltr-inline">{{ $formattedDate }}</div>
        @else
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span @class(['fw-medium small text-break', 'ltr-inline' => $ltr])>{{ filled($value) ? $value : $fallback }}</span>
                @if ($copyable && filled($value))
                    <button
                        type="button"
                        class="btn btn-sm btn-light-subtle-border py-0 px-1 flex-shrink-0"
                        data-copy-text="{{ $value }}"
                        data-copied-label="{{ __('media::media.copied') }}"
                        title="{{ __('media::media.copied') }}"
                    >
                        <i class="bi bi-clipboard"></i>
                    </button>
                @endif
            </div>
        @endif
    </div>
</div>
