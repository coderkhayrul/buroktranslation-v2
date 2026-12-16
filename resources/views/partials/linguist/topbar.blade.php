@php
    $lgUser = auth('linguist')->user();
    $lgName = $lgUser?->fullName() ?? 'Linguist';
@endphp
<header class="topbar" id="topbar">
  <button type="button" class="tb-btn tb-menu" id="sidebarToggle" aria-label="Toggle menu" aria-controls="sidebar"><i class="fa-solid fa-bars-staggered"></i></button>

  <div class="tb-actions ms-auto">
    @if ($lgUser)
    <form method="POST" action="{{ route('linguist.availability') }}" class="d-inline">
      @csrf
      <input type="hidden" name="is_available" value="{{ $lgUser->is_available ? 0 : 1 }}">
      <button type="submit" class="btn btn-sm {{ $lgUser->is_available ? 'btn-brand' : 'btn-ghost-ad' }}" aria-pressed="{{ $lgUser->is_available ? 'true' : 'false' }}" title="{{ $lgUser->is_available ? 'You get new offers. Click to go away.' : 'You get no new offers. Click to become available.' }}">
        <i class="fa-solid fa-circle fa-2xs"></i><span>{{ $lgUser->is_available ? 'Available' : 'Away' }}</span>
      </button>
    </form>
    @endif

    <button type="button" class="tb-btn" id="themeToggle" aria-label="Switch to dark mode" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Dark mode"><i class="fa-solid fa-moon"></i></button>

    <div class="dropdown">
      <button type="button" class="tb-profile" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="{{ asset('assets/admin/img/favicon.svg') }}" alt="" width="36" height="36">
        <span class="tb-profile-text d-none d-lg-block"><strong>{{ $lgName }}</strong><small>Linguist</small></span>
        <i class="fa-solid fa-chevron-down d-none d-lg-inline"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end ad-menu profile-menu">
        <li class="profile-card">
          <img src="{{ asset('assets/admin/img/favicon.svg') }}" alt="" width="44" height="44">
          <div><strong>{{ $lgName }}</strong><small>{{ $lgUser?->email }}</small></div>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="{{ route('linguist.profile.edit') }}"><i class="fa-regular fa-user"></i>Profile & availability</a></li>
        <li><a class="dropdown-item" href="{{ route('linguist.payouts.index') }}#method"><i class="fa-solid fa-building-columns"></i>Payout method</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ route('linguist.logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-right-from-bracket"></i>Log out</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</header>
