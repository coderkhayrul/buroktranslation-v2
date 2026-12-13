<header class="topbar" id="topbar">
  <button type="button" class="tb-btn tb-menu" id="sidebarToggle" aria-label="Toggle menu" aria-controls="sidebar"><i class="fa-solid fa-bars-staggered"></i></button>

  <button type="button" class="tb-search" data-bs-toggle="modal" data-bs-target="#cmdPalette">
    <i class="fa-solid fa-magnifying-glass"></i>
    <span>Search orders, customers, pages</span>
    <kbd><span class="kbd-mod">Ctrl</span> K</kbd>
  </button>

  <div class="tb-actions">
    <button type="button" class="tb-btn d-md-none" data-bs-toggle="modal" data-bs-target="#cmdPalette" aria-label="Search"><i class="fa-solid fa-magnifying-glass"></i></button>

    <div class="dropdown">
      <button type="button" class="btn btn-brand btn-sm tb-create" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-plus"></i><span class="d-none d-sm-inline">Create</span></button>
      <ul class="dropdown-menu dropdown-menu-end ad-menu">
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-cart-plus"></i>New order</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-user-plus"></i>New customer</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-file-invoice-dollar"></i>New invoice</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-ticket"></i>New promo code</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-pen-nib"></i>Write a blog post</a></li>
      </ul>
    </div>

    <button type="button" class="tb-btn" id="themeToggle" aria-label="Switch to dark mode" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Dark mode"><i class="fa-solid fa-moon"></i></button>
    <button type="button" class="tb-btn d-none d-lg-inline-grid" id="fullscreenToggle" aria-label="Full screen" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-title="Full screen"><i class="fa-solid fa-expand"></i></button>

    <div class="dropdown">
      <button type="button" class="tb-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications, 4 unread">
        <i class="fa-regular fa-bell"></i><span class="tb-dot" id="notifDot">4</span>
      </button>
      <div class="dropdown-menu dropdown-menu-end ad-menu notif-menu">
        <div class="notif-head">
          <strong>Notifications</strong>
          <button type="button" class="link-btn" id="markAllRead">Mark all as read</button>
        </div>
        <ul class="notif-list list-unstyled" id="notifList">
          <li class="unread"><span class="notif-icon critical"><i class="fa-solid fa-triangle-exclamation"></i></span><div><p><strong>BT-482913</strong> is due in 2 hours and still in review.</p><small>5 min ago</small></div></li>
          <li class="unread"><span class="notif-icon"><i class="fa-solid fa-cart-shopping"></i></span><div><p>New certified order from <strong>Maria Torres</strong>, $66.00.</p><small>12 min ago</small></div></li>
          <li class="unread"><span class="notif-icon warn"><i class="fa-solid fa-rotate-left"></i></span><div><p>Refund requested for <strong>BT-480211</strong>.</p><small>40 min ago</small></div></li>
          <li class="unread"><span class="notif-icon"><i class="fa-solid fa-user-pen"></i></span><div><p><strong>3 new</strong> translator applications.</p><small>1 hour ago</small></div></li>
          <li><span class="notif-icon"><i class="fa-solid fa-star"></i></span><div><p>New 5-star review from <strong>Arif H.</strong></p><small>3 hours ago</small></div></li>
        </ul>
        <a href="#" class="notif-all">View all notifications</a>
      </div>
    </div>

    @php
        // The admin guard arrives with the auth phase; until then these fall back to placeholders.
        $adminUser = config('auth.guards.admin') ? auth('admin')->user() : null;
        $adminName = $adminUser?->name ?? 'Admin';
        $adminEmail = $adminUser?->email ?? '';
        $adminRole = 'Admin';
    @endphp
    <div class="dropdown">
      <button type="button" class="tb-profile" data-bs-toggle="dropdown" aria-expanded="false">
        <img src="{{ asset('admin/img/favicon.svg') }}" alt="{{ $adminName }}" width="36" height="36">
        <span class="tb-profile-text d-none d-lg-block"><strong>{{ $adminName }}</strong><small>{{ $adminRole }}</small></span>
        <i class="fa-solid fa-chevron-down d-none d-lg-inline"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end ad-menu profile-menu">
        <li class="profile-card">
          <img src="{{ asset('admin/img/favicon.svg') }}" alt="" width="44" height="44">
          <div><strong>{{ $adminName }}</strong><small>{{ $adminEmail }}</small><span class="role-chip"><i class="fa-solid fa-shield-halved"></i>{{ $adminRole }}</span></div>
        </li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="#"><i class="fa-regular fa-user"></i>My profile</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-gear"></i>Account settings</a></li>
        <li><a class="dropdown-item" href="#"><i class="fa-solid fa-clock-rotate-left"></i>Activity log</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
          <form method="POST" action="{{ url('/admin/logout') }}">
            @csrf
            <button type="submit" class="dropdown-item text-danger-soft"><i class="fa-solid fa-right-from-bracket"></i>Log out</button>
          </form>
        </li>
      </ul>
    </div>
  </div>
</header>
