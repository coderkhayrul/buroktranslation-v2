<aside class="sidebar" id="sidebar" aria-label="Admin navigation">
  <div class="sidebar-head">
    <a href="{{ route('admin.dashboard') }}" class="sb-brand">
      <img src="{{ asset('assets/admin/img/favicon.svg') }}" width="36" height="36" alt="">
      <span class="sb-brand-text">Burok<span>Admin</span></span>
    </a>
    <button type="button" class="sb-close d-xl-none" data-sidebar-close aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
  </div>

  <nav class="sidebar-nav" id="sidebarNav">
    <p class="sb-label">Main</p>
    <ul class="sb-menu list-unstyled">
      <li><a href="{{ route('admin.dashboard') }}" class="sb-link @if (request()->routeIs('admin.dashboard')) active @endif" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a></li>
      <li><a href="#" class="sb-link"><i class="fa-solid fa-chart-line"></i><span>Analytics</span></a></li>
    </ul>

    @can('orders.view')
    @php
        $ordOpen = request()->routeIs('admin.orders.*');
        $ordTab = request()->routeIs('admin.orders.index') ? (string) request('tab', 'all') : null;
        $ordLinks = ['all' => 'All orders', 'unassigned' => 'Unassigned', 'in-progress' => 'In progress', 'due-today' => 'Due today', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    @endphp
    <p class="sb-label">Orders</p>
    <ul class="sb-menu list-unstyled">
      <li>
        <a href="#sbOrders" class="sb-link sb-toggle" data-bs-toggle="collapse" role="button" aria-expanded="true" aria-controls="sbOrders"><i class="fa-solid fa-cart-shopping"></i><span>Orders</span>@if ($orderCounts['open'] > 0)<span class="sb-badge">{{ $orderCounts['open'] }}</span>@endif<i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul class="sb-sub collapse show list-unstyled" id="sbOrders">
          @foreach ($ordLinks as $key => $label)
            <li><a href="{{ route('admin.orders.index', $key === 'all' ? [] : ['tab' => $key]) }}" @if ($ordTab === $key) class="active" aria-current="page" @endif>{{ $label }}@if ($key === 'unassigned' && $orderCounts['unassigned'] > 0) <span class="sb-pill warn">{{ $orderCounts['unassigned'] }}</span>@elseif ($key === 'due-today' && $orderCounts['due_today'] > 0) <span class="sb-pill">{{ $orderCounts['due_today'] }}</span>@endif</a></li>
          @endforeach
        </ul>
      </li>
      <li><a href="{{ route('admin.quotes.index') }}" class="sb-link @if (request()->routeIs('admin.quotes.*')) active @endif" @if (request()->routeIs('admin.quotes.*')) aria-current="page" @endif><i class="fa-solid fa-file-invoice"></i><span>Quotes</span></a></li>
      <li><a href="{{ route('admin.shipping.index') }}" class="sb-link @if (request()->routeIs('admin.shipping.*')) active @endif" @if (request()->routeIs('admin.shipping.*')) aria-current="page" @endif><i class="fa-solid fa-truck-fast"></i><span>Shipping</span>@if ($orderCounts['to_ship'] > 0)<span class="sb-badge">{{ $orderCounts['to_ship'] }}</span>@endif</a></li>
    </ul>
    @endcan

    <p class="sb-label">Translation</p>
    <ul class="sb-menu list-unstyled">
      @canany(['linguists.view', 'orders.view'])
      @php $lgOpen = request()->routeIs('admin.linguists.*', 'admin.linguist-applications.*', 'admin.assignments.*', 'admin.linguist-payouts.*'); @endphp
      <li>
        <a href="#sbLinguists" class="sb-link sb-toggle @unless ($lgOpen) collapsed @endunless" data-bs-toggle="collapse" role="button" aria-expanded="{{ $lgOpen ? 'true' : 'false' }}" aria-controls="sbLinguists"><i class="fa-solid fa-user-pen"></i><span>Linguists</span><i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul class="sb-sub collapse @if ($lgOpen) show @endif list-unstyled" id="sbLinguists">
          @can('linguists.view')
          <li><a href="{{ route('admin.linguists.index') }}" @if (request()->routeIs('admin.linguists.*')) class="active" aria-current="page" @endif>All linguists</a></li>
          <li><a href="{{ route('admin.linguist-applications.index') }}" @if (request()->routeIs('admin.linguist-applications.*')) class="active" aria-current="page" @endif>Applications @if ($pendingApplications > 0)<span class="sb-pill">{{ $pendingApplications }}</span>@endif</a></li>
          @endcan
          @can('orders.view')
          <li><a href="{{ route('admin.assignments.index') }}" @if (request()->routeIs('admin.assignments.*')) class="active" aria-current="page" @endif>Assignments</a></li>
          @endcan
          @can('linguists.view')
          <li><a href="{{ route('admin.linguist-payouts.index') }}" @if (request()->routeIs('admin.linguist-payouts.*')) class="active" aria-current="page" @endif>Payouts</a></li>
          @endcan
        </ul>
      </li>
      @endcanany
      @can('content.manage')
      <li><a href="{{ route('admin.languages.index') }}" class="sb-link @if (request()->routeIs('admin.languages.*')) active @endif" @if (request()->routeIs('admin.languages.*')) aria-current="page" @endif><i class="fa-solid fa-language"></i><span>Languages</span></a></li>
      @endcan
      @can('content.manage')
      <li><a href="{{ route('admin.document-types.index') }}" class="sb-link @if (request()->routeIs('admin.document-types.*')) active @endif" @if (request()->routeIs('admin.document-types.*')) aria-current="page" @endif><i class="fa-solid fa-file-lines"></i><span>Document types</span></a></li>
      @endcan
    </ul>

    @can('customers.view')
    <p class="sb-label">Customers</p>
    <ul class="sb-menu list-unstyled">
      <li><a href="{{ route('admin.customers.index') }}" class="sb-link @if (request()->routeIs('admin.customers.*')) active @endif" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif><i class="fa-solid fa-users"></i><span>Customers</span></a></li>
      @feature('business_accounts') {{-- switched off: config/features.php --}}
      <li><a href="{{ route('admin.business-accounts.index') }}" class="sb-link @if (request()->routeIs('admin.business-accounts.*')) active @endif" @if (request()->routeIs('admin.business-accounts.*')) aria-current="page" @endif><i class="fa-solid fa-building"></i><span>Business accounts</span></a></li>
      @endfeature
      <li><a href="{{ route('admin.reviews.index') }}" class="sb-link @if (request()->routeIs('admin.reviews.*')) active @endif" @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif><i class="fa-solid fa-star"></i><span>Reviews</span>@if (($pendingReviews ?? 0) > 0)<span class="sb-badge warn" title="Reviews waiting for approval">{{ $pendingReviews }}</span>@endif</a></li>
    </ul>
    @endcan

    @canany(['payments.view', 'promo_codes.manage'])
    <p class="sb-label">Finance</p>
    <ul class="sb-menu list-unstyled">
      @can('payments.view')
      <li><a href="{{ route('admin.payments.index') }}" class="sb-link @if (request()->routeIs('admin.payments.*')) active @endif" @if (request()->routeIs('admin.payments.*')) aria-current="page" @endif><i class="fa-solid fa-credit-card"></i><span>Payments</span></a></li>
      <li><a href="{{ route('admin.invoices.index') }}" class="sb-link @if (request()->routeIs('admin.invoices.*')) active @endif" @if (request()->routeIs('admin.invoices.*')) aria-current="page" @endif><i class="fa-solid fa-file-invoice-dollar"></i><span>Invoices</span></a></li>
      <li><a href="{{ route('admin.refunds.index') }}" class="sb-link @if (request()->routeIs('admin.refunds.*')) active @endif" @if (request()->routeIs('admin.refunds.*')) aria-current="page" @endif><i class="fa-solid fa-rotate-left"></i><span>Refunds</span>@if ($openRefunds > 0)<span class="sb-badge warn" title="Refund requests waiting">{{ $openRefunds }}</span>@endif</a></li>
      @endcan
      @can('promo_codes.manage')
      <li><a href="{{ route('admin.promo-codes.index') }}" class="sb-link @if (request()->routeIs('admin.promo-codes.*')) active @endif" @if (request()->routeIs('admin.promo-codes.*')) aria-current="page" @endif><i class="fa-solid fa-ticket"></i><span>Promo codes</span></a></li>
      @endcan
    </ul>
    @endcanany

    @can('content.manage')
    <p class="sb-label">Content</p>
    <ul class="sb-menu list-unstyled">
      <li><a href="{{ route('admin.pages.index') }}" class="sb-link @if (request()->routeIs('admin.pages.*')) active @endif" @if (request()->routeIs('admin.pages.*')) aria-current="page" @endif><i class="fa-solid fa-file"></i><span>Pages</span></a></li>
      <li><a href="{{ route('admin.blog.index') }}" class="sb-link @if (request()->routeIs('admin.blog.*', 'admin.blog-categories.*')) active @endif" @if (request()->routeIs('admin.blog.*', 'admin.blog-categories.*')) aria-current="page" @endif><i class="fa-solid fa-newspaper"></i><span>Blog</span></a></li>
      <li><a href="{{ route('admin.faqs.index') }}" class="sb-link @if (request()->routeIs('admin.faqs.*', 'admin.faq-categories.*')) active @endif" @if (request()->routeIs('admin.faqs.*', 'admin.faq-categories.*')) aria-current="page" @endif><i class="fa-solid fa-circle-question"></i><span>FAQ</span></a></li>
      <li><a href="{{ route('admin.media.index') }}" class="sb-link @if (request()->routeIs('admin.media.*')) active @endif" @if (request()->routeIs('admin.media.*')) aria-current="page" @endif><i class="fa-solid fa-photo-film"></i><span>Media library</span></a></li>
      <li><a href="{{ route('admin.seo.edit') }}" class="sb-link @if (request()->routeIs('admin.seo.*')) active @endif" @if (request()->routeIs('admin.seo.*')) aria-current="page" @endif><i class="fa-solid fa-sitemap"></i><span>SEO</span></a></li>
    </ul>
    @endcan

    @can('support.view')
    <p class="sb-label">Support</p>
    <ul class="sb-menu list-unstyled">
      <li><a href="{{ route('admin.tickets.index') }}" class="sb-link @if (request()->routeIs('admin.tickets.*')) active @endif" @if (request()->routeIs('admin.tickets.*')) aria-current="page" @endif><i class="fa-solid fa-headset"></i><span>Tickets</span>@if ($openTickets > 0)<span class="sb-badge" title="Open tickets">{{ $openTickets }}</span>@endif</a></li>
      <li><a href="{{ route('admin.messages.index') }}" class="sb-link @if (request()->routeIs('admin.messages.*')) active @endif" @if (request()->routeIs('admin.messages.*')) aria-current="page" @endif><i class="fa-solid fa-envelope"></i><span>Messages</span>@if ($newMessages > 0)<span class="sb-badge warn" title="New messages">{{ $newMessages }}</span>@endif</a></li>
    </ul>
    @endcan

    <p class="sb-label">System</p>
    <ul class="sb-menu list-unstyled">
      @if (auth('admin')->user()?->canAny(['payments.view', 'orders.view', 'linguists.view']))
      <li><a href="{{ route('admin.reports.index') }}" class="sb-link @if (request()->routeIs('admin.reports.*')) active @endif" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif><i class="fa-solid fa-chart-pie"></i><span>Reports</span></a></li>
      @endif
      @can('admins.view')
      <li><a href="{{ route('admin.admins.index') }}" class="sb-link @if (request()->routeIs('admin.admins.*', 'admin.roles.*')) active @endif" @if (request()->routeIs('admin.admins.*', 'admin.roles.*')) aria-current="page" @endif><i class="fa-solid fa-user-shield"></i><span>Admins and roles</span></a></li>
      @endcan
      @can('settings.manage')
      @php $inSettings = request()->routeIs('admin.settings.*'); @endphp
      <li>
        <a href="#sbSettings" class="sb-link sb-toggle @unless ($inSettings) collapsed @endunless @if ($inSettings) active @endif" data-bs-toggle="collapse" role="button" aria-expanded="{{ $inSettings ? 'true' : 'false' }}" aria-controls="sbSettings"><i class="fa-solid fa-gear"></i><span>Settings</span><i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul class="sb-sub collapse list-unstyled @if ($inSettings) show @endif" id="sbSettings">
          <li><a href="{{ route('admin.settings.general.edit') }}" @if (request()->routeIs('admin.settings.general.*', 'admin.settings.mail.*', 'admin.settings.sms.*', 'admin.settings.tracking.*')) class="active" aria-current="page" @endif>General</a></li>
          <li><a href="{{ route('admin.settings.pricing.edit') }}" @if (request()->routeIs('admin.settings.pricing.*')) class="active" aria-current="page" @endif>Pricing</a></li>
          <li><a href="{{ route('admin.settings.payments.edit') }}" @if (request()->routeIs('admin.settings.payments.*')) class="active" aria-current="page" @endif>Payment gateways</a></li>
          <li><a href="{{ route('admin.settings.email-templates.index') }}" @if (request()->routeIs('admin.settings.email-templates.*')) class="active" aria-current="page" @endif>Email templates</a></li>
          <li><a href="{{ route('admin.settings.notifications.edit') }}" @if (request()->routeIs('admin.settings.notifications.*')) class="active" aria-current="page" @endif>Notifications</a></li>
        </ul>
      </li>
      @endcan
      @can('activity_logs.view')
      <li><a href="{{ route('admin.activity-logs.index') }}" class="sb-link @if (request()->routeIs('admin.activity-logs.*')) active @endif" @if (request()->routeIs('admin.activity-logs.*')) aria-current="page" @endif><i class="fa-solid fa-clock-rotate-left"></i><span>Activity log</span></a></li>
      @endcan
    </ul>
  </nav>

  <div class="sidebar-foot">
    <div class="sb-storage">
      <div class="sb-storage-head"><span><i class="fa-solid fa-database"></i>File storage</span><strong>68%</strong></div>
      <div class="sb-meter" role="progressbar" aria-label="File storage used" aria-valuenow="68" aria-valuemin="0" aria-valuemax="100"><span style="width:68%"></span></div>
      <small>340 GB of 500 GB used</small>
    </div>
    <a href="{{ url('/') }}" class="sb-site" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View website</span></a>
  </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
