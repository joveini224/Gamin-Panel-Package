@extends('core::layouts.admin')

@section('title', __('users::users.show_title'))
@section('page_id', 'usersShowPage')

@section('content')
  <x-core::ui.page-header
    :title="$user->name"
    :subtitle="__('users::users.show_subtitle')"
  >
    <x-slot:actions>
      <x-core::ui.button
        :href="route('users.edit', $user)"
        variant="primary"
        size="sm"
        icon="bi-pencil-square"
        :label="__('users::users.actions.edit')"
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
    <div class="d-flex flex-column gap-3">
    <x-core::detail.section :title="__('users::users.sections.account')" icon="bi-person-badge">
      <x-core::detail.field
        :label="__('users::users.fields.avatar')"
        type="avatar"
        :value="$avatarUrl"
        :avatar-name="$user->name"
        col="col-12"
      />

      <x-core::detail.field
        :label="__('users::users.fields.name')"
        :value="$user->name"
      />

      <x-core::detail.field
        :label="__('users::users.fields.email')"
        :value="$user->email"
        :ltr="true"
        :copyable="true"
      />

      <x-core::detail.field
        :label="__('users::users.fields.status')"
        type="badge"
        :value="$user->email_verified_at ? 'verified' : 'unverified'"
        :colors="['verified' => 'success', 'unverified' => 'warning']"
        :labels="['verified' => __('users::users.status.verified'), 'unverified' => __('users::users.status.unverified')]"
      />

      <x-core::detail.field
        :label="__('users::users.fields.created_at')"
        type="date"
        :value="$user->created_at"
      />

      <x-core::detail.field
        :label="__('users::users.fields.updated_at')"
        type="date"
        :value="$user->updated_at"
      />
    </x-core::detail.section>

    <x-core::detail.section :title="__('users::users.sections.security')" icon="bi-shield-lock">
      <x-core::detail.field
        :label="__('users::users.fields.roles')"
        type="badges"
        :value="$roleNames"
        :colors="['super-admin' => 'danger', 'admin' => 'primary', 'user' => 'secondary']"
        col="col-12 col-md-6"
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
        col="col-12 col-md-6"
      />
    </x-core::detail.section>
    </div>
  </x-core::ui.tab-layout>
@endsection
