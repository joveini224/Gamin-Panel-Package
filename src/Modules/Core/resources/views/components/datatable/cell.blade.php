@php
    /** @var \Gamino\Panel\Modules\Core\DataTable\Column $col */
    $isSubCell = $isSubCell ?? false;
    $isFirstSub = $isFirstSub ?? true;
@endphp

@if ($col->formatter !== null)
    {!! ($col->formatter)($record) !!}
@elseif ($col->type === 'stack')
    <div @class([
        'd-flex',
        'flex-wrap align-items-center gap-2' => $col->stackInline,
        'flex-column gap-1' => ! $col->stackInline,
    ])>
        @foreach ($col->subColumns as $sub)
            <div @class(['d-inline-flex align-items-center gap-1' => $col->showSubLabels])>
                @if ($col->showSubLabels)
                    <span class="text-muted" style="font-size: 0.72rem;">{{ $sub->label }}:</span>
                @endif
                @include('core::components.datatable.cell', [
                    'col' => $sub,
                    'record' => $record,
                    'isSubCell' => true,
                    'isFirstSub' => $loop->first,
                ])
            </div>
        @endforeach
    </div>
@elseif ($col->type === 'avatar')
    @php
        $avatarSrc = $col->srcResolver ? ($col->srcResolver)($record) : null;
        $avatarName = (string) ($col->fallbackResolver ? ($col->fallbackResolver)($record) : $col->resolveRawValue($record));
        $avatarSub = $col->subtitleResolver ? ($col->subtitleResolver)($record) : null;
    @endphp
    <div class="d-flex align-items-center gap-2">
        <x-core::ui.avatar :name="$avatarName" :src="$avatarSrc" size="sm" tone="primary" />
        <div class="overflow-hidden">
            <div class="fw-semibold small text-truncate">{{ $avatarName }}</div>
            @if ($avatarSub)
                <div class="text-muted ltr-inline text-truncate" style="font-size: 0.74rem;">{{ $avatarSub }}</div>
            @endif
        </div>
    </div>
@elseif ($col->type === 'image')
    @php
        $imgSrc = $col->srcResolver ? ($col->srcResolver)($record) : $col->resolveRawValue($record);
    @endphp
    <div
        @class(['d-inline-flex align-items-center justify-content-center border bg-body-tertiary overflow-hidden', 'rounded-2' => $col->imageRounded])
        style="width: {{ $col->imageSize }}px; height: {{ $col->imageSize }}px;"
    >
        @if ($imgSrc)
            <img src="{{ $imgSrc }}" alt="" class="w-100 h-100 object-fit-cover" loading="lazy" />
        @else
            <i class="bi bi-image text-muted"></i>
        @endif
    </div>
@elseif ($col->type === 'badge')
    @php
        $rawVal = $col->resolveRawValue($record);
        $badgeColor = $col->resolveBadgeColor($rawVal, $record, 'secondary');
        $badgeLabel = $col->resolveBadgeLabel($rawVal, $record);
    @endphp
    <x-core::ui.badge :variant="$badgeColor" :text="$badgeLabel" />
@elseif ($col->type === 'badges')
    @php
        $rawItems = $col->resolveRawValue($record);
        $badgeList = is_iterable($rawItems) ? collect($rawItems)->all() : ($rawItems !== null ? [$rawItems] : []);
    @endphp
    @if ($badgeList !== [])
        <div class="d-flex flex-wrap gap-1">
            @foreach ($badgeList as $bVal)
                @php
                    $bColor = $col->resolveBadgeColor($bVal, $record, 'primary');
                    $bLabel = $col->resolveBadgeLabel($bVal, $record);
                @endphp
                <x-core::ui.badge :variant="$bColor" :text="$bLabel" />
            @endforeach
        </div>
    @else
        <span class="text-muted small">{{ $col->emptyText }}</span>
    @endif
@elseif ($col->type === 'boolean')
    @php
        $boolVal = (bool) $col->resolveRawValue($record);
    @endphp
    <x-core::ui.badge
        :variant="$boolVal ? 'success' : 'secondary'"
        :text="$boolVal ? __('core::datatable.yes') : __('core::datatable.no')"
    />
@else
    @php
        $plain = $col->resolvePlainValue($record);
    @endphp
    <span
        @class([
            'fw-semibold small' => $isSubCell && $isFirstSub,
            'text-muted' => $isSubCell && ! $isFirstSub,
            'small' => ! $isSubCell,
            'ltr-inline' => $col->ltr,
        ])
        @if ($isSubCell && ! $isFirstSub) style="font-size: 0.75rem;" @endif
    >{{ $plain }}</span>
@endif
