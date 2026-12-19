@extends('core::layouts.admin')

@section('title', __('users::users.edit_title'))
@section('page_id', 'usersEditPage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::users.edit_title')"
    :subtitle="__('users::users.edit_subtitle')"
  >
    <x-slot:actions>
      <x-core::ui.button
        :href="route('users.show', $user)"
        variant="light-subtle-border"
        size="sm"
        icon="bi-eye"
        :label="__('core::datatable.view')"
      />
      <x-core::ui.button
        :href="route('users.index')"
        variant="light-subtle-border"
        size="sm"
        icon="bi-arrow-right"
        :icon-flip="true"
        :label="__('users::users.back_to_list')"
      />
    </x-slot:actions>
  </x-core::ui.page-header>

  <x-core::ui.tab-layout :tabs="$tabs">
    <x-core::ui.card :title="__('users::users.sections.account')" icon="bi-pencil-square">
    <form method="POST" action="{{ route('users.update', $user) }}" autocomplete="off" @validateRequest(\Gamino\Panel\Modules\Users\Http\Requests\UpdateUserRequest::class)>
      @csrf
      @method('PUT')

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <x-core::form.input
            name="name"
            id="userName"
            :label="__('users::users.fields.name')"
            icon="bi-person"
            :value="$user->name"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12 col-md-6">
          <x-core::form.input
            name="email"
            id="userEmail"
            type="email"
            :label="__('users::users.fields.email')"
            icon="bi-envelope"
            :value="$user->email"
            :ltr="true"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12 col-md-6">
          <x-core::form.password
            name="password"
            id="userPassword"
            :label="__('users::users.fields.password')"
            :hint="__('users::users.fields.password_optional_hint')"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12 col-md-6">
          <x-core::form.select
            name="roles"
            id="userRoles"
            :label="__('users::users.fields.roles')"
            :options="array_combine($roles, $roles)"
            :selected="$selectedRoles"
            :placeholder="__('users::users.filters.role')"
            :multiple="true"
            :enhanced="true"
            :searchable="true"
            :clearable="true"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12">
          <x-media::picker
            name="avatar_media_id"
            id="userAvatarMediaId"
            :label="__('users::users.fields.avatar')"
            :value="$avatarMediaId"
            :preview-url="$avatarUrl"
            :file-name="$avatarName"
            type="image"
            visibility="public"
            :crop="true"
            :crop-aspect-ratio="1"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12">
          <x-core::form.checkbox
            name="email_verified"
            id="userEmailVerified"
            :label="__('users::users.fields.email_verified')"
            :checked="(bool) old('email_verified', $user->email_verified_at !== null)"
            :switch="true"
            wrapper-class="mb-0"
          />
        </div>
      </div>

      <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <x-core::ui.button
          :href="route('users.index')"
          variant="light-subtle-border"
          :label="__('core::datatable.confirm_cancel')"
        />
        <x-core::ui.button
          type="submit"
          variant="primary"
          icon="bi-check2-circle"
          :label="__('users::users.actions.update')"
        />
      </div>
    </form>
    </x-core::ui.card>
  </x-core::ui.tab-layout>
@endsection
