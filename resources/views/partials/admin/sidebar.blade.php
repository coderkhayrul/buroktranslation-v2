{{-- Admin sidebar. Active and open states come from $nav (App\Support\AdminNav, shared by the sidebar view composer):
     a link is active on its own route and its child routes; a dropdown's <li> is "active open" and its <ul> "show"
     when one of its children is active, and collapsed otherwise. admin.js keeps "open" in step when it is toggled by hand. --}}
@php
    $ordTab = $nav->ordersTab();
    $ordLinks = ['all' => 'All orders', 'unassigned' => 'Unassigned', 'in-progress' => 'In progress', 'due-today' => 'Due today', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
    $ordOpen = $nav->active('admin.orders.*');
    $lgOpen = $nav->active('admin.linguists.*', 'admin.linguist-applications.*', 'admin.assignments.*', 'admin.linguist-payouts.*');
    $setOpen = $nav->active('admin.settings.*');
    $setGeneral = ['admin.settings.general.*', 'admin.settings.mail.*', 'admin.settings.sms.*', 'admin.settings.tracking.*'];
@endphp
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
      @php $on = $nav->active('admin.dashboard'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.dashboard') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-gauge-high"></i><span>Dashboard</span></a></li>
      @can('dashboard.view')
      @php $on = $nav->active('admin.analytics.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.analytics.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-chart-line"></i><span>Analytics</span></a></li>
      @endcan
    </ul>

    @can('orders.view')
    <p class="sb-label">Orders</p>
    <ul class="sb-menu list-unstyled">
      <li @class(['active open' => $ordOpen])>
        <a href="#sbOrders" @class(['sb-link', 'sb-toggle', 'active' => $ordOpen, 'collapsed' => ! $ordOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $ordOpen ? 'true' : 'false' }}" aria-controls="sbOrders"><i class="fa-solid fa-cart-shopping"></i><span>Orders</span>@if ($orderCounts['open'] > 0)<span class="sb-badge">{{ $orderCounts['open'] }}</span>@endif<i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul @class(['sb-sub', 'collapse', 'show' => $ordOpen, 'list-unstyled']) id="sbOrders">
          @foreach ($ordLinks as $key => $label)
            @php $on = $ordTab === $key; @endphp
            <li @class(['active' => $on])><a href="{{ route('admin.orders.index', $key === 'all' ? [] : ['tab' => $key]) }}" @if ($on) class="active" aria-current="page" @endif>{{ $label }}@if ($key === 'unassigned' && $orderCounts['unassigned'] > 0) <span class="sb-pill warn">{{ $orderCounts['unassigned'] }}</span>@elseif ($key === 'due-today' && $orderCounts['due_today'] > 0) <span class="sb-pill">{{ $orderCounts['due_today'] }}</span>@endif</a></li>
          @endforeach
        </ul>
      </li>
      @php $on = $nav->active('admin.quotes.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.quotes.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-file-invoice"></i><span>Quotes</span></a></li>
      @php $on = $nav->active('admin.shipping.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.shipping.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-truck-fast"></i><span>Shipping</span>@if ($orderCounts['to_ship'] > 0)<span class="sb-badge">{{ $orderCounts['to_ship'] }}</span>@endif</a></li>
    </ul>
    @endcan

    <p class="sb-label">Translation</p>
    <ul class="sb-menu list-unstyled">
      @canany(['linguists.view', 'orders.view'])
      <li @class(['active open' => $lgOpen])>
        <a href="#sbLinguists" @class(['sb-link', 'sb-toggle', 'active' => $lgOpen, 'collapsed' => ! $lgOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $lgOpen ? 'true' : 'false' }}" aria-controls="sbLinguists"><i class="fa-solid fa-user-pen"></i><span>Linguists</span><i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul @class(['sb-sub', 'collapse', 'show' => $lgOpen, 'list-unstyled']) id="sbLinguists">
          @can('linguists.view')
          @php $on = $nav->active('admin.linguists.*'); @endphp
          <li @class(['active' => $on])><a href="{{ route('admin.linguists.index') }}" @if ($on) class="active" aria-current="page" @endif>All linguists</a></li>
          @php $on = $nav->active('admin.linguist-applications.*'); @endphp
          <li @class(['active' => $on])><a href="{{ route('admin.linguist-applications.index') }}" @if ($on) class="active" aria-current="page" @endif>Applications @if ($pendingApplications > 0)<span class="sb-pill">{{ $pendingApplications }}</span>@endif</a></li>
          @endcan
          @can('orders.view')
          @php $on = $nav->active('admin.assignments.*'); @endphp
          <li @class(['active' => $on])><a href="{{ route('admin.assignments.index') }}" @if ($on) class="active" aria-current="page" @endif>Assignments</a></li>
          @endcan
          @can('linguists.view')
          @php $on = $nav->active('admin.linguist-payouts.*'); @endphp
          <li @class(['active' => $on])><a href="{{ route('admin.linguist-payouts.index') }}" @if ($on) class="active" aria-current="page" @endif>Payouts</a></li>
          @endcan
        </ul>
      </li>
      @endcanany
      @can('content.manage')
      @php $on = $nav->active('admin.languages.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.languages.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-language"></i><span>Languages</span></a></li>
      @php $on = $nav->active('admin.document-types.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.document-types.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-file-lines"></i><span>Document types</span></a></li>
      @endcan
    </ul>

    @can('customers.view')
    <p class="sb-label">Customers</p>
    <ul class="sb-menu list-unstyled">
      @php $on = $nav->active('admin.customers.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.customers.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-users"></i><span>Customers</span></a></li>
      @feature('business_accounts') {{-- switched off: config/features.php --}}
      @php $on = $nav->active('admin.business-accounts.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.business-accounts.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-building"></i><span>Business accounts</span></a></li>
      @endfeature
      @php $on = $nav->active('admin.reviews.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.reviews.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-star"></i><span>Reviews</span>@if (($pendingReviews ?? 0) > 0)<span class="sb-badge warn" title="Reviews waiting for approval">{{ $pendingReviews }}</span>@endif</a></li>
    </ul>
    @endcan

    @canany(['payments.view', 'promo_codes.manage'])
    <p class="sb-label">Finance</p>
    <ul class="sb-menu list-unstyled">
      @can('payments.view')
      @php $on = $nav->active('admin.payments.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.payments.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-credit-card"></i><span>Payments</span></a></li>
      @php $on = $nav->active('admin.invoices.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.invoices.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-file-invoice-dollar"></i><span>Invoices</span></a></li>
      @php $on = $nav->active('admin.refunds.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.refunds.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-rotate-left"></i><span>Refunds</span>@if ($openRefunds > 0)<span class="sb-badge warn" title="Refund requests waiting">{{ $openRefunds }}</span>@endif</a></li>
      @endcan
      @can('promo_codes.manage')
      @php $on = $nav->active('admin.promo-codes.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.promo-codes.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-ticket"></i><span>Promo codes</span></a></li>
      @endcan
    </ul>
    @endcanany

    @can('content.manage')
    <p class="sb-label">Content</p>
    <ul class="sb-menu list-unstyled">
      @php $on = $nav->active('admin.pages.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.pages.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-file"></i><span>Pages</span></a></li>
      @php $on = $nav->active('admin.blog.*', 'admin.blog-categories.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.blog.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-newspaper"></i><span>Blog</span></a></li>
      @php $on = $nav->active('admin.faqs.*', 'admin.faq-categories.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.faqs.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-circle-question"></i><span>FAQ</span></a></li>
      @php $on = $nav->active('admin.media.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.media.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-photo-film"></i><span>Media library</span></a></li>
      @php $on = $nav->active('admin.seo.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.seo.edit') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-sitemap"></i><span>SEO</span></a></li>
    </ul>
    @endcan

    @can('support.view')
    <p class="sb-label">Support</p>
    <ul class="sb-menu list-unstyled">
      @php $on = $nav->active('admin.tickets.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.tickets.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-headset"></i><span>Tickets</span>@if ($openTickets > 0)<span class="sb-badge" title="Open tickets">{{ $openTickets }}</span>@endif</a></li>
      @php $on = $nav->active('admin.messages.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.messages.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-envelope"></i><span>Messages</span>@if ($newMessages > 0)<span class="sb-badge warn" title="New messages">{{ $newMessages }}</span>@endif</a></li>
    </ul>
    @endcan

    <p class="sb-label">System</p>
    <ul class="sb-menu list-unstyled">
      @if (auth('admin')->user()?->canAny(['payments.view', 'orders.view', 'linguists.view']))
      @php $on = $nav->active('admin.reports.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.reports.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-chart-pie"></i><span>Reports</span></a></li>
      @endif
      @can('admins.view')
      @php $on = $nav->active('admin.admins.*', 'admin.roles.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.admins.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-user-shield"></i><span>Admins and roles</span></a></li>
      @endcan
      @can('settings.manage')
      <li @class(['active open' => $setOpen])>
        <a href="#sbSettings" @class(['sb-link', 'sb-toggle', 'active' => $setOpen, 'collapsed' => ! $setOpen]) data-bs-toggle="collapse" role="button" aria-expanded="{{ $setOpen ? 'true' : 'false' }}" aria-controls="sbSettings"><i class="fa-solid fa-gear"></i><span>Settings</span><i class="fa-solid fa-chevron-down sb-caret"></i></a>
        <ul @class(['sb-sub', 'collapse', 'show' => $setOpen, 'list-unstyled']) id="sbSettings">
          @foreach ([
              [$setGeneral, 'admin.settings.general.edit', 'General'],
              [['admin.settings.homepage.*'], 'admin.settings.homepage.edit', 'Homepage'],
              [['admin.settings.pricing.*'], 'admin.settings.pricing.edit', 'Pricing'],
              [['admin.settings.payments.*'], 'admin.settings.payments.edit', 'Payment gateways'],
              [['admin.settings.email-templates.*'], 'admin.settings.email-templates.index', 'Email templates'],
              [['admin.settings.error-pages.*'], 'admin.settings.error-pages.index', 'Error pages'],
              [['admin.settings.notifications.*'], 'admin.settings.notifications.edit', 'Notifications'],
          ] as [$patterns, $routeName, $label])
            @php $on = $nav->active(...$patterns); @endphp
            <li @class(['active' => $on])><a href="{{ route($routeName) }}" @if ($on) class="active" aria-current="page" @endif>{{ $label }}</a></li>
          @endforeach
        </ul>
      </li>
      @endcan
      @can('activity_logs.view')
      @php $on = $nav->active('admin.activity-logs.*'); @endphp
      <li @class(['active' => $on])><a href="{{ route('admin.activity-logs.index') }}" @class(['sb-link', 'active' => $on]) @if ($on) aria-current="page" @endif><i class="fa-solid fa-clock-rotate-left"></i><span>Activity log</span></a></li>
      @endcan
    </ul>
  </nav>

  <div class="sidebar-foot">
    <div class="sb-storage">
      <div class="sb-storage-head"><span><i class="fa-solid fa-database"></i>File storage</span><strong>{{ isset($storage['percent']) ? $storage['percent'].'%' : ($storage['used'] ?? '') }}</strong></div>
      @isset($storage['percent'])
      <div class="sb-meter" role="progressbar" aria-label="File storage used" aria-valuenow="{{ $storage['percent'] }}" aria-valuemin="0" aria-valuemax="100"><span @class(['bg-warning' => $storage['status'] === 'warning', 'bg-danger' => $storage['status'] === 'critical']) style="width:{{ $storage['percent'] }}%"></span></div>
      <small>{{ $storage['used'] }} of {{ $storage['quota'] }} used</small>
      @else
      <small>{{ isset($storage['used']) ? 'No storage limit set' : 'Usage unavailable' }}</small>
      @endisset
    </div>
    <a href="{{ url('/') }}" class="sb-site" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i><span>View website</span></a>
  </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
