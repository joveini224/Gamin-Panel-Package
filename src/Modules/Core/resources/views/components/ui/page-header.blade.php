@props([
    'title',
    'titleEn' => null,
    'subtitle' => null,
    'subtitleEn' => null,
    'breadcrumbs' => null,
    'autoBreadcrumbs' => true,
])

@php
    $resolvedBreadcrumbs = $autoBreadcrumbs
        ? app(\Gamino\Panel\Modules\Core\Navigation\BreadcrumbManager::class)->resolve(is_array($breadcrumbs) ? $breadcrumbs : null)
        : (is_array($breadcrumbs) ? $breadcrumbs : []);
@endphp

<div {{ $attributes->class(['page-header']) }}>
    <div>
        @isset($breadcrumb)
            <div class="mb-1">{{ $breadcrumb }}</div>
        @elseif (count($resolvedBreadcrumbs) > 1)
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    @foreach ($resolvedBreadcrumbs as $crumb)
                        @if (! empty($crumb['url']) && ! $loop->last)
                            <li class="breadcrumb-item">
                                <a href="{{ $crumb['url'] }}" class="text-decoration-none text-body-secondary">{{ $crumb['label'] }}</a>
                            </li>
                        @else
                            <li class="breadcrumb-item active" aria-current="page">{{ $crumb['label'] }}</li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endisset

        <h1 class="page-title" @if ($titleEn) data-fa="{{ $title }}" data-en="{{ $titleEn }}" @endif>{{ $title }}</h1>

        @if ($subtitle)
            <p class="text-body-secondary mb-0 small" @if ($subtitleEn) data-fa="{{ $subtitle }}" data-en="{{ $subtitleEn }}" @endif>{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="d-flex align-items-center gap-2 flex-wrap">
            {{ $actions }}
        </div>
    @endisset
</div>
