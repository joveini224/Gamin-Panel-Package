@props([
    'headers' => [],
    'responsive' => true,
    'striped' => false,
    'hover' => false,
    'compact' => false,
    'isEmpty' => false,
    'emptyText' => null,
    'emptyTextEn' => null,
    'colspan' => null,
])

@php
    $resolvedColspan = $colspan ?? max(count($headers), 1);
    $resolvedEmptyText = $emptyText ?? __('core::common.empty_records');
    $resolvedEmptyTextEn = $emptyTextEn ?? ($emptyText === null ? __('core::common.empty_records', [], 'en') : null);
@endphp

@if ($responsive)
    <div class="table-responsive">
@endif

<table {{ $attributes->class([
    'table table-modern mb-0',
    'table-striped' => $striped,
    'table-hover' => $hover,
    'table-sm' => $compact,
]) }}>
    @if (isset($head))
        <thead>
            {{ $head }}
        </thead>
    @elseif (count($headers) > 0)
        <thead>
            <tr>
                @foreach ($headers as $header)
                    @php
                        $isArray = is_array($header);
                        $headerLabel = $isArray ? ($header['label'] ?? '') : $header;
                        $headerEn = $isArray ? ($header['en'] ?? null) : null;
                        $headerClass = $isArray ? ($header['class'] ?? null) : null;
                    @endphp
                    <th @class([$headerClass => filled($headerClass)]) @if ($headerEn) data-fa="{{ $headerLabel }}" data-en="{{ $headerEn }}" @endif>{{ $headerLabel }}</th>
                @endforeach
            </tr>
        </thead>
    @endif

    <tbody>
        @if ($isEmpty)
            @isset($empty)
                {{ $empty }}
            @else
                <tr>
                    <td colspan="{{ $resolvedColspan }}" class="text-center text-muted py-4" @if ($resolvedEmptyTextEn) data-fa="{{ $resolvedEmptyText }}" data-en="{{ $resolvedEmptyTextEn }}" @endif>{{ $resolvedEmptyText }}</td>
                </tr>
            @endisset
        @else
            {{ $slot }}
        @endif
    </tbody>
</table>

@if ($responsive)
    </div>
@endif
