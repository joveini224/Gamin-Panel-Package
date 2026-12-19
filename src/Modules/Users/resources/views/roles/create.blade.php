@extends('core::layouts.admin')

@section('title', __('users::roles.create_title'))
@section('page_id', 'rolesCreatePage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::roles.create_title')"
    :subtitle="__('users::roles.create_subtitle')"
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

  <x-core::ui.card :title="__('users::roles.create_title')" icon="bi-shield-plus">
    <form method="POST" action="{{ route('roles.store') }}" @validateRequest(\Gamino\Panel\Modules\Users\Http\Requests\StoreRoleRequest::class)>
      @csrf

      <div class="row g-3">
        <div class="col-12 col-md-6">
          <x-core::form.input
            name="name"
            id="roleName"
            :label="__('users::roles.fields.name')"
            icon="bi-shield"
            :ltr="true"
            wrapper-class="mb-0"
          />
        </div>

        <div class="col-12">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
            <label class="form-label fw-medium mb-0">{{ __('users::roles.fields.permissions') }}</label>
            <div class="d-flex align-items-center gap-2">
              <button type="button" class="btn btn-sm btn-light-subtle-border" data-perm-toggle-all="check">
                <i class="bi bi-check2-all"></i>
                <span>{{ __('users::users.actions.select_all') }}</span>
              </button>
              <button type="button" class="btn btn-sm btn-light-subtle-border" data-perm-toggle-all="uncheck">
                <i class="bi bi-x-lg"></i>
                <span>{{ __('users::users.actions.deselect_all') }}</span>
              </button>
            </div>
          </div>

          <div class="d-flex flex-column gap-3">
            @foreach ($permissionGroups as $group => $perms)
              <div class="border rounded-3 overflow-hidden">
                <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-body-tertiary border-bottom">
                  <div class="form-check m-0">
                    <input
                      type="checkbox"
                      class="form-check-input"
                      id="create_role_perm_group_{{ $group }}"
                      data-perm-group-toggle="{{ $group }}"
                    />
                    <label class="form-check-label fw-semibold small text-body" for="create_role_perm_group_{{ $group }}">
                      {{ \Gamino\Panel\Modules\Users\Support\PermissionLabel::group($group) }}
                    </label>
                  </div>
                  <span class="text-muted small">{{ count($perms) }}</span>
                </div>
                <div class="p-3">
                  <div class="row g-2">
                    @foreach ($perms as $perm)
                      <div class="col-12 col-sm-6 col-md-4 col-xl-3">
                        <div class="form-check m-0">
                          <input
                            type="checkbox"
                            class="form-check-input"
                            name="permissions[]"
                            id="perm_{{ str_replace('.', '_', $perm) }}"
                            value="{{ $perm }}"
                            @checked(in_array($perm, (array) old('permissions', []), true))
                            data-perm-checkbox="{{ $group }}"
                          />
                          <label class="form-check-label small" for="perm_{{ str_replace('.', '_', $perm) }}">
                            {{ \Gamino\Panel\Modules\Users\Support\PermissionLabel::item($perm) }}
                          </label>
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
              </div>
            @endforeach
          </div>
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
          :label="__('users::roles.actions.save')"
        />
      </div>
    </form>
  </x-core::ui.card>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', function () {
    function syncGroupToggle(group) {
      var boxes = Array.from(document.querySelectorAll('[data-perm-checkbox="' + group + '"]'));
      var toggle = document.querySelector('[data-perm-group-toggle="' + group + '"]');
      if (!toggle || !boxes.length) return;
      var checkedCount = boxes.filter(function (cb) { return cb.checked; }).length;
      toggle.checked = checkedCount === boxes.length;
      toggle.indeterminate = checkedCount > 0 && checkedCount < boxes.length;
    }

    document.querySelectorAll('[data-perm-group-toggle]').forEach(function (toggle) {
      var group = toggle.getAttribute('data-perm-group-toggle');
      syncGroupToggle(group);
      toggle.addEventListener('change', function () {
        document.querySelectorAll('[data-perm-checkbox="' + group + '"]').forEach(function (cb) {
          cb.checked = toggle.checked;
        });
      });
    });

    document.querySelectorAll('[data-perm-checkbox]').forEach(function (cb) {
      cb.addEventListener('change', function () {
        syncGroupToggle(cb.getAttribute('data-perm-checkbox'));
      });
    });

    document.querySelectorAll('[data-perm-toggle-all]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var shouldCheck = btn.getAttribute('data-perm-toggle-all') === 'check';
        document.querySelectorAll('[data-perm-checkbox]').forEach(function (cb) {
          cb.checked = shouldCheck;
        });
        document.querySelectorAll('[data-perm-group-toggle]').forEach(function (toggle) {
          toggle.checked = shouldCheck;
          toggle.indeterminate = false;
        });
      });
    });
  });
</script>
@endpush
