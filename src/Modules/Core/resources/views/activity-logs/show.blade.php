@extends('core::layouts.admin')

@section('title', __('core::activity.detail_title'))

@section('content')
    <x-core::ui.page-header :title="__('core::activity.detail_title')">
        <x-slot:actions>
            <x-core::ui.button :href="route('core.activity-logs.index')" variant="outline-secondary" icon="bi-arrow-right">
                {{ __('core::activity.back') }}
            </x-core::ui.button>
        </x-slot:actions>
    </x-core::ui.page-header>

    <div class="row g-3">
        <div class="col-lg-5">
            <x-core::ui.card :title="__('core::activity.info')" icon="bi-info-circle">
                <x-core::detail.field :label="__('core::activity.fields.action')" :value="__('core::activity.actions.'.$log->action)" />
                <x-core::detail.field :label="__('core::activity.fields.subject_type')" :value="$log->subject_type ? class_basename($log->subject_type) : '—'" />
                <x-core::detail.field :label="__('core::activity.fields.subject_label')" :value="$log->subject_label ?? '—'" />
                <x-core::detail.field :label="__('core::activity.fields.user')" :value="$log->user?->name ?? __('core::activity.system')" />
                <x-core::detail.field :label="__('core::activity.fields.ip_address')" :value="$log->ip_address ?? '—'" :ltr="true" />
                <x-core::detail.field :label="__('core::activity.fields.created_at')" :value="$log->created_at?->format('Y-m-d H:i:s') ?? '—'" :ltr="true" />
            </x-core::ui.card>
        </div>
        <div class="col-lg-7">
            <x-core::ui.card :title="__('core::activity.changes')" icon="bi-code-square">
                @if (! empty($log->properties))
                    <pre class="bg-body-tertiary p-3 rounded-3 small mb-0" dir="ltr" style="max-height: 460px; overflow: auto;">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                @else
                    <p class="text-muted small mb-0">{{ __('core::common.empty_records') }}</p>
                @endif
            </x-core::ui.card>
        </div>
    </div>
@endsection
