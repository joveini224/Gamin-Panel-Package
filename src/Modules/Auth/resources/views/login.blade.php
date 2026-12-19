@extends('core::layouts.auth')

@section('title', __('auth::login.page_title'))
@section('page_id', 'loginPage')

@section('content')
  <x-core::ui.card class="auth-card" body-class="p-4 p-sm-5" data-component="login-card">
    <!-- Brand Header -->
    <div class="text-center mb-4">
      <div class="auth-brand-box mx-auto mb-3">
        <i class="bi bi-layers-half"></i>
      </div>
      <h1 class="h5 fw-bold mb-1">{{ __('auth::login.heading') }}</h1>
      <p class="text-muted small mb-0">{{ __('auth::login.subtitle') }}</p>
    </div>

    @if (request('logged_out') || $errors->any())
      @push('scripts')
        <script>
          document.addEventListener('DOMContentLoaded', () => {
            @if (request('logged_out'))
              window.GaminoApp?.toast(@json(__('auth::login.logged_out')), 'info');
            @endif
            @if ($errors->any())
              window.GaminoApp?.toast(@json($errors->first()), 'danger');
            @endif
          });
        </script>
      @endpush
    @endif

    <!-- Login Form -->
    <form method="POST" action="{{ route('auth.login.submit') }}" id="loginForm" data-server-submit="true" @validateRequest(\Gamino\Panel\Modules\Auth\Http\Requests\LoginRequest::class)>
      @csrf

      <x-core::form.input
        name="email"
        id="loginEmail"
        type="email"
        :label="__('core::common.email')"
        icon="bi-envelope"
        :placeholder="__('auth::login.email_placeholder')"
        :invalid-feedback="__('auth::login.email_invalid_feedback')"
        autocomplete="username"
        :ltr="true"
        :required="true"
        autofocus
      />

      <x-core::form.password
        name="password"
        id="loginPassword"
        :label="__('core::common.password')"
        :placeholder="__('auth::login.password_placeholder')"
        :invalid-feedback="__('auth::login.password_invalid_feedback')"
        autocomplete="current-password"
        minlength="4"
        :required="true"
      />

      <div class="d-flex align-items-center justify-content-between mb-4">
        <x-core::form.checkbox
          name="remember"
          id="loginRemember"
          :label="__('auth::login.remember_me')"
          :checked="true"
          wrapper-class="m-0"
        />

        <x-core::ui.badge
          variant="success"
          icon="bi-shield-check"
          :text="__('auth::login.secure_connection')"
          style="font-size: 0.7rem;"
        />
      </div>

      <x-core::ui.button
        type="submit"
        variant="primary"
        icon="bi-box-arrow-in-left"
        :icon-flip="true"
        :block="true"
        :label="__('auth::login.submit')"
        id="loginSubmitBtn"
        class="auth-submit-btn"
      />
    </form>

    <!-- Demo Account Quick-Fill Box -->
    <div class="auth-demo-box mt-4">
      <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
        <span class="small fw-semibold text-body-secondary d-inline-flex align-items-center gap-1">
          <i class="bi bi-info-circle text-primary"></i>
          <span>{{ __('auth::login.demo_title') }}</span>
        </span>

        <x-core::ui.button
          variant="light-subtle-border"
          size="sm"
          icon="bi-magic"
          :label="__('auth::login.demo_quick_fill')"
          id="fillDemoLoginBtn"
          class="py-0 px-2"
          style="font-size: 0.74rem;"
        />
      </div>
      <div class="d-flex flex-column gap-1 small text-muted">
        <div class="d-flex align-items-center justify-content-between gap-2">
          <span>{{ __('auth::login.demo_email_label') }}</span>
          <code class="ltr-inline">info@gaminoit.ir</code>
        </div>
        <div class="d-flex align-items-center justify-content-between gap-2">
          <span>{{ __('auth::login.demo_password_label') }}</span>
          <code class="ltr-inline">12345678</code>
        </div>
      </div>
    </div>
  </x-core::ui.card>
@endsection
