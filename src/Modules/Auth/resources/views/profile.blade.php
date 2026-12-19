@extends('core::layouts.admin')

@section('title', __('auth::profile.page_title'))
@section('page_id', 'profilePage')

@section('content')
  <x-core::ui.page-header
    :title="__('auth::profile.heading')"
    :subtitle="__('auth::profile.subtitle')"
  />

  <div class="row g-3">
    <!-- Account Summary -->
    <div class="col-12 col-lg-4">
      <x-core::ui.card
        :title="__('auth::profile.summary_title')"
        icon="bi-person-badge"
        class="h-100"
      >
        <div class="text-center mb-4">
          <x-core::ui.avatar
            :name="$user->name"
            :src="$avatarUrl"
            size="xl"
            tone="primary"
            status="online"
            class="mx-auto mb-3"
          />
          <h2 class="h6 fw-bold mb-1">{{ $user->name }}</h2>
          <div class="small text-muted ltr-inline">{{ $user->email }}</div>
        </div>

        <div class="d-flex flex-column gap-2 pt-3 border-top small">
          <div class="d-flex align-items-center justify-content-between gap-2">
            <span class="text-body-secondary">{{ __('auth::profile.email_status') }}</span>
            @if ($user->email_verified_at)
              <x-core::ui.badge
                variant="success"
                icon="bi-patch-check-fill"
                :text="__('auth::profile.verified')"
              />
            @else
              <x-core::ui.badge
                variant="warning"
                icon="bi-exclamation-circle"
                :text="__('auth::profile.unverified')"
              />
            @endif
          </div>

          <div class="d-flex align-items-center justify-content-between gap-2">
            <span class="text-body-secondary">{{ __('auth::profile.joined_at') }}</span>
            <span class="ltr-inline fw-medium">{{ $user->created_at?->format('Y-m-d H:i') }}</span>
          </div>

          <div class="d-flex align-items-center justify-content-between gap-2">
            <span class="text-body-secondary">{{ __('auth::profile.updated_at') }}</span>
            <span class="ltr-inline fw-medium">{{ $user->updated_at?->format('Y-m-d H:i') }}</span>
          </div>
        </div>
      </x-core::ui.card>
    </div>

    <!-- Profile Edit & Password Change Forms -->
    <div class="col-12 col-lg-8 d-flex flex-column gap-3">
      <!-- Profile Information Form -->
      <x-core::ui.card
        :title="__('auth::profile.info_title')"
        :subtitle="__('auth::profile.info_subtitle')"
        icon="bi-person-lines-fill"
      >
        <form method="POST" action="{{ route('auth.profile.update') }}" id="profileInfoForm" enctype="multipart/form-data" @validateRequest(\Gamino\Panel\Modules\Auth\Http\Requests\UpdateProfileRequest::class)>
          @csrf
          @method('PUT')

          <div class="row g-3">
            <div class="col-12 col-md-6">
              <x-core::form.input
                name="name"
                id="profileName"
                :label="__('core::common.name')"
                icon="bi-person"
                :value="$user->name"
                :placeholder="__('auth::profile.name_placeholder')"
                error-bag="profile"
                wrapper-class="mb-0"
                autocomplete="name"
                :required="true"
              />
            </div>

            <div class="col-12 col-md-6">
              <x-core::form.input
                name="email"
                id="profileEmail"
                type="email"
                :label="__('core::common.email')"
                icon="bi-envelope"
                :value="$user->email"
                :placeholder="__('auth::profile.email_placeholder')"
                error-bag="profile"
                wrapper-class="mb-0"
                autocomplete="email"
                :ltr="true"
                :required="true"
              />
            </div>

            <div class="col-12">
              <x-media::picker
                name="avatar_media_id"
                id="profileAvatarMediaId"
                :label="__('auth::profile.avatar')"
                :hint="__('auth::profile.avatar_hint')"
                :value="$avatarMediaId"
                :preview-url="$avatarUrl"
                :file-name="$avatarName"
                type="image"
                visibility="public"
                :crop="true"
                :crop-aspect-ratio="1"
                error-bag="profile"
                wrapper-class="mb-0"
              />
            </div>
          </div>

          <div class="d-flex justify-content-end mt-4">
            <x-core::ui.button
              type="submit"
              variant="primary"
              icon="bi-check2-circle"
              :label="__('core::common.save_changes')"
            />
          </div>
        </form>
      </x-core::ui.card>

      <!-- Change Password Form -->
      <x-core::ui.card
        :title="__('auth::profile.password_title')"
        :subtitle="__('auth::profile.password_subtitle')"
        icon="bi-shield-lock"
      >
        <form method="POST" action="{{ route('auth.profile.password.update') }}" id="profilePasswordForm" @validateRequest(\Gamino\Panel\Modules\Auth\Http\Requests\UpdatePasswordRequest::class)>
          @csrf
          @method('PUT')
          <input type="text" name="username" value="{{ $user->email }}" autocomplete="username" class="visually-hidden" tabindex="-1" aria-hidden="true">

          <div class="row g-3">
            <div class="col-12">
              <x-core::form.password
                name="current_password"
                id="profileCurrentPassword"
                :label="__('auth::profile.current_password')"
                :placeholder="__('auth::profile.current_password_placeholder')"
                error-bag="password"
                wrapper-class="mb-0"
                autocomplete="current-password"
                :required="true"
              />
            </div>

            <div class="col-12 col-md-6">
              <x-core::form.password
                name="password"
                id="profileNewPassword"
                :label="__('auth::profile.new_password')"
                :placeholder="__('auth::profile.new_password_placeholder')"
                error-bag="password"
                wrapper-class="mb-0"
                autocomplete="new-password"
                minlength="8"
                :required="true"
              />
            </div>

            <div class="col-12 col-md-6">
              <x-core::form.password
                name="password_confirmation"
                id="profileConfirmPassword"
                :label="__('auth::profile.confirm_password')"
                :placeholder="__('auth::profile.confirm_password_placeholder')"
                error-bag="password"
                wrapper-class="mb-0"
                autocomplete="new-password"
                minlength="8"
                :required="true"
              />
            </div>
          </div>

          <div class="d-flex justify-content-end mt-4">
            <x-core::ui.button
              type="submit"
              variant="primary"
              icon="bi-key"
              :label="__('auth::profile.password_submit')"
            />
          </div>
        </form>
      </x-core::ui.card>
    </div>
  </div>
@endsection
