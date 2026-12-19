@extends('core::layouts.admin')

@section('title', __('users::users.create_title'))
@section('page_id', 'usersCreatePage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::users.create_title')"
    :subtitle="__('users::users.create_subtitle')"
  >
    <x-slot:actions>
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

  <x-core::ui.card :title="__('users::users.sections.account')" icon="bi-person-plus">
    <form method="POST" action="{{ route('users.store') }}" autocomplete="off" @validateRequest(\Gamino\Panel\Modules\Users\Http\Requests\StoreUserRequest::class)>
      @csrf

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <x-core::form.input
            name="name"
            id="userName"
            :label="__('users::users.fields.name')"
            icon="bi-person"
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
            :ltr="true"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12 col-md-6">
          <x-core::form.password
            name="password"
            id="userPassword"
            :label="__('users::users.fields.password')"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12 col-md-6">
          <x-core::form.select
            name="roles"
            id="userRoles"
            :label="__('users::users.fields.roles')"
            :options="array_combine($roles, $roles)"
            :selected="[]"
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
            :checked="(bool) old('email_verified', true)"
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
          :label="__('users::users.actions.save')"
        />
      </div>
    </form>
  </x-core::ui.card>
@endsection
