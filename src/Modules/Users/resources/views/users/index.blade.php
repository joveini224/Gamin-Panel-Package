@extends('core::layouts.admin')

@section('title', __('users::users.page_title'))
@section('page_id', 'usersIndexPage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::users.heading')"
    :subtitle="__('users::users.subtitle')"
  />

  <x-core::datatable.view :table="$table" />
@endsection
