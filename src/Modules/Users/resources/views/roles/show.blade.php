@extends('core::layouts.admin')

@section('title', __('users::roles.show_title'))
@section('page_id', 'rolesShowPage')

@section('content')
  <x-core::ui.page-header
    :title="$role->name"
    :subtitle="__('users::roles.show_subtitle')"
  >
    <x-slot:actions>
      <x-core::ui.button
        :href="route('roles.edit', $role)"
        variant="primary"
        size="sm"
        icon="bi-pencil-square"
        :label="__('core::datatable.edit')"
      />
      <x-core::ui.button
        :href="route('roles.index')"
        variant="light-subtle-border"
        size="sm"
        icon="bi-arrow-right"
        :icon-flip="true"
        :label="__('users::roles.back_to_list')"
      />
    </x-slot:actions>
  </x-core::ui.page-header>

  <x-core::ui.tab-layout :tabs="$tabs">
    <x-core::detail.section :title="__('users::roles.show_title')" icon="bi-shield-check">
    <x-core::detail.field
      :label="__('users::roles.fields.name')"
      type="badge"
      :value="$role->name"
      :colors="['super-admin' => 'danger', 'admin' => 'primary', 'user' => 'secondary']"
    />

    <x-core::detail.field
      :label="__('users::roles.fields.guard_name')"
      :value="$role->guard_name"
      :ltr="true"
    />

    <x-core::detail.field
      :label="__('users::roles.fields.users_count')"
      :value="$role->users_count"
    />

    <x-core::detail.field
      :label="__('users::roles.fields.created_at')"
      type="date"
      :value="$role->created_at"
    />

    @php
      $permissionLabels = [];
      foreach ($permissionNames as $permName) {
          $permissionLabels[$permName] = \Gamino\Panel\Modules\Users\Support\PermissionLabel::item($permName);
      }
    @endphp
    <x-core::detail.field
      :label="__('users::roles.fields.permissions')"
      type="badges"
      :value="$permissionNames"
      :labels="$permissionLabels"
      variant="info"
      col="col-12"
    />
  </x-core::detail.section>
  </x-core::ui.tab-layout>
@endsection
