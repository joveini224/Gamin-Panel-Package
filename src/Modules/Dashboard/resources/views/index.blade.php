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
    @forelse ($stats as $stat)
      <div class="col-12 col-sm-6 col-xl-3">
        <x-core::ui.stat-card
          :title="$stat['title']"
          :value="$stat['value']"
          :badge="$stat['badge']"
          :badge-variant="$stat['badgeVariant']"
          :badge-ltr="(bool) ($stat['badgeLtr'] ?? false)"
          :icon="$stat['icon']"
          :variant="$stat['variant']"
          :href="$stat['href']"
        />
      </div>
    @empty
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
    @endforelse
  </div>

  <!-- Registered Module Widgets -->
  @if (! empty($widgets))
    <div class="row g-3 mb-4">
      @foreach ($widgets as $widget)
        <div class="{{ $widget['col'] }}">
          @include($widget['view'], array_merge($widget['data'], ['widgetTitle' => $widget['title'], 'widgetIcon' => $widget['icon']]))
        </div>
      @endforeach
    </div>
  @endif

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
