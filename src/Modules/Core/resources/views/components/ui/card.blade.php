@props([
    'title' => null,
    'titleEn' => null,
    'subtitle' => null,
    'subtitleEn' => null,
    'icon' => null,
    'hover' => false,
    'flush' => false,
    'headerClass' => null,
    'bodyClass' => null,
    'footerClass' => null,
])

<div {{ $attributes->class(['card', 'card-hover' => $hover]) }}>
    @if (isset($header))
        <div @class(['card-header', $headerClass])>
            {{ $header }}
        </div>
    @elseif ($title || $subtitle || isset($actions))
        <div @class(['card-header d-flex align-items-center justify-content-between gap-2 flex-wrap', $headerClass])>
            <div>
                @if ($title)
                    <h5 class="card-title-sm d-flex align-items-center gap-2 mb-0">
                        @if ($icon)
                            <i class="bi {{ $icon }} text-primary"></i>
                        @endif
                        <span @if ($titleEn) data-fa="{{ $title }}" data-en="{{ $titleEn }}" @endif>{{ $title }}</span>
                    </h5>
                @endif

                @if ($subtitle)
                    <p class="text-body-secondary small mb-0 mt-1" @if ($subtitleEn) data-fa="{{ $subtitle }}" data-en="{{ $subtitleEn }}" @endif>{{ $subtitle }}</p>
                @endif
            </div>

            @isset($actions)
                <div class="d-flex align-items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    @if ($flush)
        {{ $slot }}
    @else
        <div @class(['card-body', $bodyClass])>
            {{ $slot }}
        </div>
    @endif

    @isset($footer)
        <div @class(['card-footer', $footerClass])>
            {{ $footer }}
        </div>
    @endisset
</div>
