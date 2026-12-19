@props([
    'tabs',
    'orientation' => null,
])

@php
    $nav = $tabs instanceof \Gamino\Panel\Modules\Core\Navigation\TabNav
        ? $tabs
        : \Gamino\Panel\Modules\Core\Navigation\TabNav::make(is_array($tabs) ? $tabs : []);

    $resolvedOrientation = $orientation !== null
        ? (strtolower((string) $orientation) === 'horizontal' ? 'horizontal' : 'vertical')
        : $nav->orientation;

    $items = $nav->resolve();
@endphp

@if ($items === [])
    {{ $slot }}
@elseif ($resolvedOrientation === 'horizontal')
    <div {{ $attributes->class(['d-flex flex-column gap-3']) }}>
        <div class="gamino-htabs-bar">
            @foreach ($items as $item)
                @php
                    $isActive = $item->isActive();
                    $badgeVal = $item->resolvedBadge();
                @endphp
                <a
                    href="{{ $item->resolvedUrl() }}"
                    @if ($item->target && ! $item->isDisabled) target="{{ $item->target }}" @endif
                    @class([
                        'gamino-htabs-item',
                        'is-active' => $isActive,
                        'is-disabled' => $item->isDisabled,
                    ])
                    @if ($item->isDisabled) aria-disabled="true" tabindex="-1" @endif
                >
                    @if ($item->icon)
                        <i class="bi {{ $item->icon }}"></i>
                    @endif
                    <span>{{ $item->resolvedLabel() }}</span>
                    @if ($badgeVal !== null)
                        <span class="gamino-tabs-badge gamino-tabs-badge-{{ $item->badgeVariant }}">{{ $badgeVal }}</span>
                    @endif
                </a>
            @endforeach
        </div>

        <div>
            {{ $slot }}
        </div>
    </div>
@else
    <div {{ $attributes->class(['row g-3 align-items-start']) }}>
        <div class="{{ $nav->sidebarCols }}">
            <div @class(['gamino-vtabs-card', 'gamino-vtabs-sticky' => $nav->sticky])>
                @if ($nav->title || $nav->subtitle)
                    <div class="gamino-vtabs-header">
                        @if ($nav->title)
                            <div class="d-flex align-items-center gap-2 fw-semibold small text-body">
                                @if ($nav->icon)
                                    <i class="bi {{ $nav->icon }} text-primary"></i>
                                @endif
                                <span class="text-truncate">{{ __($nav->title) }}</span>
                            </div>
                        @endif
                        @if ($nav->subtitle)
                            <div class="text-muted text-truncate mt-1" style="font-size: 0.74rem;">{{ __($nav->subtitle) }}</div>
                        @endif
                    </div>
                @endif

                <nav class="gamino-vtabs-list" aria-label="Section tabs">
                    @foreach ($items as $item)
                        @php
                            $isActive = $item->isActive();
                            $badgeVal = $item->resolvedBadge();
                            $desc = $item->resolvedDescription();
                        @endphp
                        <a
                            href="{{ $item->resolvedUrl() }}"
                            @if ($item->target && ! $item->isDisabled) target="{{ $item->target }}" @endif
                            @class([
                                'gamino-vtabs-item',
                                'is-active' => $isActive,
                                'is-disabled' => $item->isDisabled,
                            ])
                            @if ($item->isDisabled) aria-disabled="true" tabindex="-1" @endif
                        >
                            @if ($item->icon)
                                <i class="bi {{ $item->icon }} gamino-vtabs-icon"></i>
                            @endif

                            <span class="flex-grow-1 overflow-hidden">
                                <span class="d-block text-truncate gamino-vtabs-label">{{ $item->resolvedLabel() }}</span>
                                @if ($desc)
                                    <span class="d-block text-truncate gamino-vtabs-desc">{{ $desc }}</span>
                                @endif
                            </span>

                            @if ($badgeVal !== null)
                                <span class="gamino-tabs-badge gamino-tabs-badge-{{ $item->badgeVariant }}">{{ $badgeVal }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
            </div>
        </div>

        <div class="{{ $nav->contentCols }}">
            {{ $slot }}
        </div>
    </div>
@endif
