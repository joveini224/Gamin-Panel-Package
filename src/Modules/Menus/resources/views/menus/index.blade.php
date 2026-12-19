@extends('core::layouts.admin')

@section('title', __('menus::menus.page_title'))
@section('page_id', 'menusIndexPage')

@section('content')
  <x-core::ui.page-header
    :title="__('menus::menus.heading')"
    :subtitle="__('menus::menus.subtitle')"
  />

  <x-core::datatable.view :table="$table" />
@endsection
