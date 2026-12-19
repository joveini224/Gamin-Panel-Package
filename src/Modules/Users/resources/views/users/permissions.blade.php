@extends('core::layouts.admin')

@section('title', __('users::users.permissions_title'))
@section('page_id', 'usersPermissionsPage')

@section('content')
  <x-core::ui.page-header
    :title="__('users::users.permissions_title')"
    :subtitle="__('users::users.permissions_subtitle')"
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

  <x-core::ui.tab-layout :tabs="$tabs">
    <x-core::ui.card :title="__('users::users.sections.direct_permissions')" icon="bi-shield-check">
      <x-slot:actions>
        <button type="button" class="btn btn-sm btn-light-subtle-border" data-perm-toggle-all="check">
          <i class="bi bi-check2-all"></i>
          <span>{{ __('users::users.actions.select_all') }}</span>
        </button>
        <button type="button" class="btn btn-sm btn-light-subtle-border" data-perm-toggle-all="uncheck">
          <i class="bi bi-x-lg"></i>
          <span>{{ __('users::users.actions.deselect_all') }}</span>
        </button>
      </x-slot:actions>

      <form method="POST" action="{{ route('users.permissions.update', $user) }}" autocomplete="off">
        @csrf
        @method('PUT')

        @php
          $checkedPermissions = (array) old('permissions', $effectivePermissions);
        @endphp

        <div class="d-flex flex-column gap-3">
          @forelse ($permissionGroups as $group => $perms)
            @php
              $allGroupChecked = count($perms) > 0 && count(array_intersect($perms, $checkedPermissions)) === count($perms);
            @endphp
            <div class="border rounded-3 overflow-hidden" data-perm-group="{{ $group }}">
              <div class="d-flex align-items-center justify-content-between px-3 py-2 bg-body-tertiary border-bottom">
                <div class="form-check m-0">
                  <input
                    type="checkbox"
                    class="form-check-input"
                    id="perm_group_{{ $group }}"
                    data-perm-group-toggle="{{ $group }}"
                    @checked($allGroupChecked)
                  />
                  <label class="form-check-label fw-semibold small text-body" for="perm_group_{{ $group }}">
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
                          id="user_perm_{{ str_replace('.', '_', $perm) }}"
                          value="{{ $perm }}"
                          @checked(in_array($perm, $checkedPermissions, true))
                          data-perm-checkbox="{{ $group }}"
                        />
                        <label class="form-check-label small" for="user_perm_{{ str_replace('.', '_', $perm) }}">
                          {{ \Gamino\Panel\Modules\Users\Support\PermissionLabel::item($perm) }}
                        </label>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          @empty
            <div class="text-center text-muted py-4 small">{{ __('core::datatable.empty') }}</div>
          @endforelse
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
            :label="__('users::users.actions.save_permissions')"
          />
        </div>
      </form>
    </x-core::ui.card>
  </x-core::ui.tab-layout>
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
