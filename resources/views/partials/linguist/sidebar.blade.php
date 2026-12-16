@php
    $lgUser = auth('linguist')->user();
    $nav = [
        ['linguist.dashboard', 'linguist.dashboard', 'fa-gauge-high', 'Dashboard', null],
        ['linguist.assignments.index', 'linguist.assignments.*', 'fa-briefcase', 'Assignments', $offeredCount > 0 ? $offeredCount : null],
        ['linguist.payouts.index', 'linguist.payouts.*', 'fa-wallet', 'Earnings & payouts', null],
        ['linguist.profile.edit', 'linguist.profile.*', 'fa-user-pen', 'Profile & availability', null],
    ];
@endphp
<aside class="sidebar" id="sidebar" aria-label="Linguist navigation">
  <div class="sidebar-head">
    <a href="{{ route('linguist.dashboard') }}" class="sb-brand">
      <img src="{{ asset('assets/admin/img/favicon.svg') }}" width="36" height="36" alt="">
      <span class="sb-brand-text">Burok<span>Linguist</span></span>
    </a>
    <button type="button" class="sb-close d-xl-none" data-sidebar-close aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
  </div>

  <nav class="sidebar-nav" id="sidebarNav">
    <p class="sb-label">Workspace</p>
    <ul class="sb-menu list-unstyled">
      @foreach ($nav as [$route, $pattern, $icon, $label, $badge])
        @php $on = request()->routeIs($pattern); @endphp
        <li><a href="{{ route($route) }}" class="sb-link @if ($on) active @endif" @if ($on) aria-current="page" @endif><i class="fa-solid {{ $icon }}"></i><span>{{ $label }}</span>@if ($badge)<span class="sb-badge warn" aria-label="{{ $badge }} new offers">{{ $badge }}</span>@endif</a></li>
      @endforeach
    </ul>
  </nav>

  <div class="sidebar-foot">
    <div class="sb-storage">
      <div class="sb-storage-head"><span><i class="fa-solid fa-circle {{ $lgUser?->is_available ? 'text-success' : '' }}"></i>{{ $lgUser?->is_available ? 'Available for work' : 'Away' }}</span></div>
      <small>Change it on your <a href="{{ route('linguist.profile.edit') }}">profile</a>.</small>
    </div>
    <a href="{{ url('/') }}" class="sb-site" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View website</span></a>
  </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
