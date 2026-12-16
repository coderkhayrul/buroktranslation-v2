@extends('layouts.admin')

@section('title', 'My profile')

@php
    $tz = $admin->displayTimezone();
    $when = fn ($date) => $date?->timezone($tz)->format('M j, Y g:i A');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'My profile',
      'sub' => $admin->email.' · '.($admin->role?->name ?? 'Admin'),
      'crumbs' => ['My profile' => null],
      'actionsView' => 'admin.profile.partials.actions-show',
  ])

  <div class="row g-3 g-xl-4">
    <div class="col-xl-4">
      <section class="ad-card h-auto" aria-labelledby="pfOverview">
        <div class="profile-hero">
          @include('admin.profile.partials.avatar', ['admin' => $admin, 'size' => 'xl', 'px' => 88, 'alt' => $admin->name])
          <div>
            <h2 id="pfOverview" class="h5 mb-1">{{ $admin->name }}</h2>
            @if ($admin->job_title)<p class="ad-card-sub mb-1">{{ $admin->job_title }}</p>@endif
            <span class="role-chip"><i class="fa-solid fa-shield-halved"></i>{{ $admin->role?->name ?? 'Admin' }}</span>
          </div>
        </div>
        @if ($admin->bio)<p class="profile-bio">{{ $admin->bio }}</p>@endif
        <a href="{{ route('admin.account.settings') }}" class="btn btn-ghost-ad w-100 mt-3"><i class="fa-solid fa-gear"></i>Account settings</a>
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="pfDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="pfDetails">Account details</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span><i class="fa-regular fa-envelope"></i>Email</span><span class="text-end text-break">{{ $admin->email }}</span></li>
          <li><span><i class="fa-solid fa-phone"></i>Phone</span><span class="text-end">{{ $admin->phone ?: '—' }}</span></li>
          <li><span><i class="fa-regular fa-clock"></i>Timezone</span><span class="text-end">{{ $tz }}@if (! $admin->timezone)<small class="d-block muted">Site default</small>@endif</span></li>
          <li><span><i class="fa-solid fa-user-shield"></i>Role</span><span class="text-end">{{ $admin->role?->name ?? '—' }}</span></li>
          <li><span><i class="fa-regular fa-calendar"></i>Member since</span><span class="text-end">{{ $admin->created_at?->timezone($tz)->format('M j, Y') ?? '—' }}</span></li>
          <li><span><i class="fa-solid fa-right-to-bracket"></i>Last sign-in</span><span class="text-end">{{ $when($admin->last_login_at) ?? 'Never' }}@if ($admin->last_login_ip)<small class="d-block muted">{{ $admin->last_login_ip }}</small>@endif</span></li>
          <li><span><i class="fa-solid fa-key"></i>Password changed</span><span class="text-end">{{ $when($admin->password_changed_at) ?? 'Not since the account was created' }}</span></li>
        </ul>
      </section>
    </div>

    <div class="col-xl-8">
      <div class="row g-3">
        <div class="col-sm-6">
          <div class="kpi">
            <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-bolt"></i></span><span class="kpi-label">Actions, last 30 days</span></div>
            <div class="kpi-value">{{ number_format($actions_30d) }}</div>
          </div>
        </div>
        <div class="col-sm-6">
          <div class="kpi">
            <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-clock-rotate-left"></i></span><span class="kpi-label">Actions, all time</span></div>
            <div class="kpi-value">{{ number_format($actions_total) }}</div>
          </div>
        </div>
      </div>

      <section class="ad-card h-auto mt-3" aria-labelledby="pfActivity">
        <div class="ad-card-head p-0 mb-3">
          <div><h2 id="pfActivity">Your recent activity</h2><p class="ad-card-sub">What you changed in the admin panel.</p></div>
          @can('activity_logs.view')<a href="{{ route('admin.activity-logs.index') }}" class="btn btn-ghost-ad btn-sm">Activity log</a>@endcan
        </div>
        @if ($recent->isEmpty())
          <p class="text-muted mb-0">Nothing yet. Changes you make show up here.</p>
        @else
        <ol class="activity list-unstyled">
          @foreach ($recent as $log)
          <li><span class="act-dot"><i class="fa-solid {{ $log->category->icon() }}"></i></span><div><p>{{ $log->description }}</p><time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->timezone($tz)->format('M j, Y g:i A') }}">{{ $log->created_at->diffForHumans() }}</time></div></li>
          @endforeach
        </ol>
        @endif
      </section>
    </div>
  </div>
@endsection
