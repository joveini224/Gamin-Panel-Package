@extends('core::layouts.admin')

@section('title', __('users::roles.edit_title'))
@section('page_id', 'rolesEditPage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::roles.edit_title')"
    :subtitle="__('users::roles.edit_subtitle')"
  >
    <x-slot:actions>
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
    <x-core::ui.card :title="__('users::roles.edit_title')" icon="bi-pencil-square">
      <form method="POST" action="{{ route('roles.update', $role) }}" autocomplete="off" @validateRequest(\Gamino\Panel\Modules\Users\Http\Requests\UpdateRoleRequest::class)>
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-12 col-md-6">
            <x-core::form.input
              name="name"
              id="roleName"
              :label="__('users::roles.fields.name')"
              icon="bi-shield"
              :value="$role->name"
              :ltr="true"
              :readonly="$role->name === 'super-admin'"
              wrapper-class="mb-0"
            />
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
          <x-core::ui.button
            :href="route('roles.index')"
            variant="light-subtle-border"
            :label="__('core::datatable.confirm_cancel')"
          />
          <x-core::ui.button
            type="submit"
            variant="primary"
            icon="bi-check2-circle"
            :label="__('users::roles.actions.update')"
          />
        </div>
      </form>
    </x-core::ui.card>
  </x-core::ui.tab-layout>
@endsection
