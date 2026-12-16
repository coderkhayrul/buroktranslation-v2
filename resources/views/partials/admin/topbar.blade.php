<header class="topbar" id="topbar">
  <button type="button" class="tb-btn tb-menu" id="sidebarToggle" aria-label="Toggle menu" aria-controls="sidebar"><i class="fa-solid fa-bars-staggered"></i></button>

  <button type="button" class="tb-search" data-bs-toggle="modal" data-bs-target="#cmdPalette">
    <i class="fa-solid fa-magnifying-glass"></i>
    <span>Search orders, customers, pages</span>
    <kbd><span class="kbd-mod">Ctrl</span> K</kbd>
  </button>

  <div class="tb-actions">
    <button type="button" class="tb-btn d-md-none" data-bs-toggle="modal" data-bs-target="#cmdPalette" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>

    {{-- Create menu: App\Services\Admin\AdminCreateMenuService (only pages this admin may open; hidden when there are none). --}}
    @if ($createGroups !== [])
    <div class="dropdown">
      <button type="button" class="btn btn-brand btn-sm tb-create" id="createToggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Create"><i class="fa-solid fa-plus"></i><span class="d-none d-sm-inline">Create</span></button>
      <ul class="dropdown-menu dropdown-menu-end ad-menu" aria-labelledby="createToggle">
        @foreach ($createGroups as $group => $items)
          @unless ($loop->first)<li><hr class="dropdown-divider"></li>@endunless
          @foreach ($items as $item)
          <li><a class="dropdown-item" href="{{ $item['url'] }}" data-create="{{ $item['route'] }}"><i class="fa-solid {{ $item['icon'] }}"></i>{{ $item['label'] }}</a></li>
          @endforeach
        @endforeach
      </ul>
    </div>
    @endif

    <button type="button" class="tb-btn" id="themeToggle" aria-label="Switch to dark mode" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Dark mode"><i class="fa-solid fa-moon"></i></button>
    <button type="button" class="tb-btn d-none d-lg-inline-grid" id="fullscreenToggle" aria-label="Full screen" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Full screen"><i class="fa-solid fa-expand"></i></button>

    <div class="dropdown">
      <button type="button" class="tb-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications{{ $notifUnread > 0 ? ', '.$notifUnread.' unread' : '' }}" id="notifToggle">
        <i class="fa-regular fa-bell"></i>@if ($notifUnread > 0)<span class="tb-dot" id="notifDot">{{ $notifUnread > 99 ? '99+' : $notifUnread }}</span>@endif
      </button>
      <div class="dropdown-menu dropdown-menu-end ad-menu notif-menu">
        <div class="notif-head">
          <strong>Notifications</strong>
          <button type="button" class="link-btn" id="markAllRead" @if ($notifUnread === 0) hidden @endif>Mark all as read</button>
        </div>
        <ul class="notif-list list-unstyled" id="notifList" data-feed-url="{{ route('admin.notifications.index') }}" data-read-all-url="{{ route('admin.notifications.read-all') }}">
          @forelse ($notifItems as $n)
          <li class="@if ($n['unread']) unread @endif" data-notif-id="{{ $n['id'] }}" data-read-url="{{ $n['read_url'] }}" role="link" tabindex="0"><span class="notif-icon {{ $n['tone'] }}"><i class="fa-solid {{ $n['icon'] }}"></i></span><div><p>{{ $n['before'] }}@if ($n['strong'] !== '')<strong>{{ $n['strong'] }}</strong>@endif{{ $n['after'] }}</p><small>{{ $n['time'] }}</small></div></li>
          @empty
          <li class="notif-empty"><span class="notif-icon"><i class="fa-regular fa-bell"></i></span><div><p>No new notifications</p><small>New orders, messages and reviews show up here.</small></div></li>
          @endforelse
        </ul>
      </div>
    </div>

    @php
        $adminUser = auth('admin')->user();
        $adminName = $adminUser?->name ?? 'Admin';
        $adminEmail = $adminUser?->email ?? '';
        $adminRole = $adminUser?->role?->name ?? 'Admin';
        $adminLabel = $adminUser?->job_title ?: $adminRole;
    @endphp
    <div class="dropdown">
      <button type="button" class="tb-profile" data-bs-toggle="dropdown" aria-expanded="false">
        @include('admin.profile.partials.avatar', ['admin' => $adminUser, 'px' => 36, 'alt' => $adminName])
        <span class="tb-profile-text d-none d-lg-block"><strong>{{ $adminName }}</strong><small>{{ $adminLabel }}</small></span>
        <i class="fa-solid fa-chevron-down d-none d-lg-inline"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end ad-menu profile-menu">
        <li class="profile-card">
          @include('admin.profile.partials.avatar', ['admin' => $adminUser, 'size' => 'lg', 'px' => 44])
          <div><strong>{{ $adminName }}</strong><small>{{ $adminEmail }}</small><span class="role-chip"><i class="fa-solid fa-shield-halved"></i>{{ $adminRole }}</span></div>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item @if (request()->routeIs('admin.profile.show')) active @endif" href="{{ route('admin.profile.show') }}"><i class="fa-regular fa-user"></i>My profile</a></li>
        <li><a class="dropdown-item @if (request()->routeIs('admin.account.settings')) active @endif" href="{{ route('admin.account.settings') }}"><i class="fa-solid fa-gear"></i>Account settings</a></li>
        @can('activity_logs.view')
        <li><a class="dropdown-item" href="{{ route('admin.activity-logs.index') }}"><i class="fa-solid fa-clock-rotate-left"></i>Activity log</a></li>
        @endcan
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-right-from-bracket"></i>Log out</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</header>
