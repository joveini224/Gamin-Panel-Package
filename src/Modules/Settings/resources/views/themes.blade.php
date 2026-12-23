@extends('core::layouts.admin')

@section('title', __('core::common.nav_themes'))

@section('content')
    <x-core::ui.page-header
        :title="__('core::common.nav_themes')"
        :subtitle="__('settings::settings.tabs.system_desc')"
    />

    @if ($themes === [])
        <x-core::ui.card>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-palette2 fs-1 d-block mb-2"></i>
                <p class="mb-0">{{ __('core::common.empty_records') }}</p>
            </div>
        </x-core::ui.card>
    @else
        <div class="row g-3">
            @foreach ($themes as $slug => $theme)
                @php
                    $isActive = $slug === $activeTheme;
                @endphp
                <div class="col-md-6 col-xl-4">
                    <div @class(['card h-100', 'border-primary shadow-sm' => $isActive])>
                        <div class="ratio ratio-16x9 bg-body-tertiary border-bottom d-flex align-items-center justify-content-center overflow-hidden">
                            @if (! empty($theme['screenshot']))
                                <img src="{{ $theme['screenshot'] }}" alt="{{ $theme['name'] }}" class="w-100 h-100 object-fit-cover" />
                            @else
                                <div class="d-flex flex-column align-items-center justify-content-center text-muted">
                                    <i class="bi bi-window-desktop fs-1 mb-1"></i>
                                    <span class="small font-monospace">{{ $slug }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                <h5 class="card-title h6 mb-0">{{ $theme['name'] }}</h5>
                                <span class="badge text-bg-light border">v{{ $theme['version'] }}</span>
                            </div>
                            @if (! empty($theme['description']))
                                <p class="card-text small text-muted mb-3">{{ $theme['description'] }}</p>
                            @endif
                            <div class="mt-auto d-flex align-items-center justify-content-between pt-2 border-top">
                                @if ($isActive)
                                    <span class="badge text-bg-success d-inline-flex align-items-center gap-1">
                                        <i class="bi bi-check-circle"></i>
                                        {{ __('core::common.status_published') }}
                                    </span>
                                @else
                                    <form action="{{ route('settings.themes.activate', ['theme' => $slug]) }}" method="POST">
                                        @csrf
                                        <x-core::ui.button type="submit" size="sm" variant="primary">
                                            {{ __('core::common.save_changes') }}
                                        </x-core::ui.button>
                                    </form>
                                @endif
                                @if (! empty($theme['author']))
                                    <span class="small text-muted">{{ $theme['author'] }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
