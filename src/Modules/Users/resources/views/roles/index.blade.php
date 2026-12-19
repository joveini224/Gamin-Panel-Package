@extends('core::layouts.admin')

@section('title', __('users::roles.page_title'))
@section('page_id', 'rolesIndexPage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::roles.heading')"
    :subtitle="__('users::roles.subtitle')"
  />

  <x-core::datatable.view :table="$table" />
@endsection
