@extends('core::layouts.admin')

@section('title', __('dashboard::dashboard.page_title'))
@section('page_id', 'dashboardPage')

@section('content')
  <!-- Page Header -->
  <x-core::ui.page-header
    :title="__('dashboard::dashboard.heading')"
    :subtitle="__('dashboard::dashboard.subtitle')"
  />

  <!-- KPI Stat Cards -->
  <div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
      <x-core::ui.stat-card
        :title="__('dashboard::dashboard.stats.total_users')"
        :value="$totalUsers"
        :badge="__('dashboard::dashboard.stats.total_users_badge')"
        badge-variant="success"
        icon="bi-people-fill"
        variant="primary"
      />
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <x-core::ui.stat-card
        :title="__('dashboard::dashboard.stats.active_users')"
        :value="$totalUsers"
        :badge="__('dashboard::dashboard.stats.active_users_badge')"
        :badge-ltr="true"
        icon="bi-person-check-fill"
        variant="success"
      />
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <x-core::ui.stat-card
        :title="__('dashboard::dashboard.stats.active_modules')"
        value="3"
        :badge="__('dashboard::dashboard.stats.active_modules_badge')"
        icon="bi-boxes"
        variant="info"
      />
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
      <x-core::ui.stat-card
        :title="__('dashboard::dashboard.stats.system_status')"
        :value="__('dashboard::dashboard.stats.system_status_value')"
        :badge="__('dashboard::dashboard.stats.system_status_badge')"
        icon="bi-shield-check"
        variant="warning"
      />
    </div>
  </div>

  <!-- Recent Users -->
  <div class="row g-3">
    <div class="col-12">
      <x-core::ui.card
        :title="__('dashboard::dashboard.recent_users.title')"
        :flush="true"
      >
        <x-core::ui.table
          :headers="[
            __('core::common.user'),
            __('core::common.email'),
            __('core::common.joined_at'),
          ]"
          :is-empty="$recentUsers->isEmpty()"
          :empty-text="__('dashboard::dashboard.recent_users.empty')"
        >
          @foreach ($recentUsers as $user)
            <tr>
              <td class="fw-semibold">{{ $user->name }}</td>
              <td><span class="ltr-inline text-muted">{{ $user->email }}</span></td>
              <td><span class="ltr-inline text-muted small">{{ $user->created_at?->format('Y-m-d H:i') }}</span></td>
            </tr>
          @endforeach
        </x-core::ui.table>
      </x-core::ui.card>
    </div>
  </div>
@endsection
