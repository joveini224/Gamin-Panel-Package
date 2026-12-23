@extends('core::layouts.admin')

@section('title', __('core::activity.heading'))

@section('content')
    <x-core::ui.page-header
        :title="__('core::activity.heading')"
        :subtitle="__('core::activity.subtitle')"
    />

    <x-core::datatable.view :table="$table" />
@endsection
