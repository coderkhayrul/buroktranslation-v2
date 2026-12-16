@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
{{-- Dashboard markup from _admin_design/index.html. Range widgets (KPIs, chart, mix, pairs) are drawn by admin.js
     from DashboardAnalyticsService data; the live lists below are rendered here. --}}
@php
    $tz = config('app.display_timezone', 'UTC');
    $initials = fn (string $name): string => mb_strtoupper(collect(preg_split('/\s+/', trim($name)) ?: [])->take(2)->map(fn (string $w): string => mb_substr($w, 0, 1))->implode(''));
@endphp
<div class="page-head">
  <div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb ad-crumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" aria-label="Dashboard"><i class="fa-solid fa-house"></i></a></li>
        <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
      </ol>
    </nav>
    <h1 class="page-title"><span id="greeting">Hello</span>, {{ Str::before($admin->name, ' ') }}</h1>
    <p class="page-sub">Here's how Burok Translation is doing. <span id="rangeNote">{{ $range->label() }}</span> compared with the period before.</p>
  </div>
  <div class="page-tools">
    <div class="seg" role="group" aria-label="Date range">
      @foreach (['today' => 'Today', '7d' => '7 days', '30d' => '30 days', '12m' => '12 months'] as $key => $text)
      <button type="button" class="seg-btn @if ($range->value === $key) active @endif" data-range="{{ $key }}" aria-pressed="{{ $range->value === $key ? 'true' : 'false' }}">{{ $text }}</button>
      @endforeach
    </div>
    @if ($canViewOrders)
    <button type="button" class="btn btn-ghost-ad" id="exportCsv"><i class="fa-solid fa-download"></i><span>Export</span></button>
    @endif
  </div>
</div>

<!-- attention banner -->
@if ($risk['urgent'] > 0)
<div class="ad-alert" id="dueAlert" role="alert">
  <span class="ad-alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
  <p><strong>{{ $risk['urgent'] }} {{ $risk['urgent'] === 1 ? 'order is' : 'orders are' }} due in less than 3 hours</strong> and {{ $risk['urgent'] === 1 ? "isn't" : "aren't" }} delivered yet. Check the deadlines list below.</p>
  <a href="#atRisk" class="btn btn-sm btn-alert">Review now</a>
  <button type="button" class="ad-alert-close" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
</div>
@endif

<!-- KPI cards -->
<div class="row g-3 g-xl-4 kpi-row" id="kpis" data-data-url="{{ route('admin.dashboard.data') }}"@if ($canViewOrders) data-orders-url="{{ route('admin.dashboard.orders') }}" data-export-url="{{ route('admin.dashboard.export') }}"@endif @if ($linguists->isNotEmpty()) data-assign-url="{{ route('admin.dashboard.bulk-assign') }}"@endif>
  <div class="col-6 col-xl-3">
    <div class="kpi" data-kpi="revenue">
      <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-dollar-sign"></i></span><span class="kpi-label">Revenue</span></div>
      <div class="kpi-value" data-value>$0</div>
      <div class="kpi-foot"><span class="delta" data-delta></span><svg class="spark" data-spark aria-hidden="true"></svg></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi" data-kpi="orders">
      <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></span><span class="kpi-label">Orders</span></div>
      <div class="kpi-value" data-value>0</div>
      <div class="kpi-foot"><span class="delta" data-delta></span><svg class="spark" data-spark aria-hidden="true"></svg></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi" data-kpi="pages">
      <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-file-lines"></i></span><span class="kpi-label">Pages translated</span></div>
      <div class="kpi-value" data-value>0</div>
      <div class="kpi-foot"><span class="delta" data-delta></span><svg class="spark" data-spark aria-hidden="true"></svg></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="kpi" data-kpi="ontime">
      <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-stopwatch"></i></span><span class="kpi-label">On-time delivery</span></div>
      <div class="kpi-value" data-value>0%</div>
      <div class="kpi-foot"><span class="delta" data-delta></span><svg class="spark" data-spark aria-hidden="true"></svg></div>
    </div>
  </div>
</div>

<!-- mini stats -->
<div class="mini-stats" id="miniStats">
  <div class="mini"><i class="fa-regular fa-clock"></i><div><strong data-mini="turnaround">{{ $initial['mini']['turnaround'] }}</strong><small>Average turnaround</small></div></div>
  <div class="mini"><i class="fa-solid fa-user-check"></i><div><strong data-mini="linguists">{{ $initial['mini']['linguists'] }}</strong><small>Active linguists</small></div></div>
  <div class="mini"><i class="fa-solid fa-star"></i><div><strong data-mini="rating">{{ $initial['mini']['rating'] }}</strong><small>Customer rating</small></div></div>
  <div class="mini"><i class="fa-solid fa-headset"></i><div><strong data-mini="tickets">{{ $initial['mini']['tickets'] }}</strong><small>Open tickets</small></div></div>
  <div class="mini"><i class="fa-solid fa-users"></i><div><strong data-mini="customers">{{ $initial['mini']['customers'] }}</strong><small>New customers</small></div></div>
</div>

<!-- Revenue chart + service mix -->
<div class="row g-3 g-xl-4">
  <div class="col-xl-8">
    <section class="ad-card" aria-labelledby="trendTitle">
      <div class="ad-card-head">
        <div>
          <h2 id="trendTitle">Revenue over time</h2>
          <p class="ad-card-sub" id="trendSub">{{ $range->sub() }} revenue, {{ Str::lower($range->label()) }}</p>
        </div>
        <div class="seg seg-sm" role="group" aria-label="Measure">
          <button type="button" class="seg-btn active" data-measure="revenue" aria-pressed="true">Revenue</button>
          <button type="button" class="seg-btn" data-measure="orders">Orders</button>
        </div>
      </div>
      <div class="trend-total"><strong id="trendTotal">$0</strong><span class="delta" id="trendDelta"></span></div>
      <div class="chart" id="trendChart" role="img" aria-label="Revenue over time"></div>
      <details class="chart-table">
        <summary>View as table</summary>
        <div class="table-responsive"><table class="table table-sm" id="trendTable"></table></div>
      </details>
    </section>
  </div>

  <div class="col-xl-4">
    <section class="ad-card" aria-labelledby="mixTitle">
      <div class="ad-card-head">
        <div><h2 id="mixTitle">Revenue by service</h2><p class="ad-card-sub" id="mixSub">{{ $range->label() }}</p></div>
      </div>
      <div class="mix-bar" id="mixBar" role="img" aria-label="Revenue split by service"></div>
      <ul class="mix-legend list-unstyled" id="mixLegend"></ul>
      <div class="addon-stats">
        <h3>Add-ons sold</h3>
        <ul class="list-unstyled" id="addonList"></ul>
      </div>
    </section>
  </div>
</div>

<!-- Pipeline, language pairs, deadlines -->
<div class="row g-3 g-xl-4">
  <div class="col-md-6 col-xl-4">
    <section class="ad-card" aria-labelledby="pipeTitle">
      <div class="ad-card-head"><div><h2 id="pipeTitle">Order pipeline</h2><p class="ad-card-sub">Orders at each stage right now</p></div></div>
      @php $pipeMax = max(1, max(array_column($pipeline, 'count'))); @endphp
      <ul class="hbars list-unstyled" id="pipeline">
        @foreach ($pipeline as $stage)
        <li><span class="hb-name"><i class="fa-solid {{ $stage['icon'] }}"></i>{{ $stage['label'] }}</span><span class="hb-val">{{ number_format($stage['count']) }}</span><div class="hb-track"><span data-w="{{ round($stage['count'] / $pipeMax * 100, 1) }}"></span></div></li>
        @endforeach
      </ul>
    </section>
  </div>
  <div class="col-md-6 col-xl-4">
    <section class="ad-card" aria-labelledby="pairsTitle">
      <div class="ad-card-head"><div><h2 id="pairsTitle">Top language pairs</h2><p class="ad-card-sub" id="pairsSub">By orders, {{ Str::lower($range->label()) }}</p></div>@can('content.manage')<a href="{{ route('admin.languages.index') }}" class="ad-link">All languages</a>@endcan</div>
      <ul class="hbars list-unstyled" id="pairs"></ul>
    </section>
  </div>
  <div class="col-xl-4" id="atRisk">
    <section class="ad-card" aria-labelledby="riskTitle">
      <div class="ad-card-head"><div><h2 id="riskTitle">Deadlines at risk</h2><p class="ad-card-sub">Due in the next 6 hours</p></div><span class="count-chip @if ($risk['urgent'] > 0) critical @endif">{{ $risk['count'] }}</span></div>
      @if ($risk['items']->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-circle-check"></i><p>Nothing is due in the next 6 hours.</p></div>
      @endif
      <ul class="risk-list list-unstyled" id="riskList">
        @foreach ($risk['items'] as $order)
          @php
              $minutes = max(0, (int) now()->diffInMinutes($order->due_at, false));
              $chip = ! $order->has_linguist
                  ? ['s-new', 'fa-user-slash', 'Unassigned']
                  : [$order->status->badge(), $order->status->icon(), $order->status->label()];
          @endphp
        <li data-due="{{ $minutes }}"><div class="risk-main"><strong>@if ($canViewOrders)<a href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a>@else{{ $order->number }}@endif</strong><small>{{ $order->source?->name_en ?? '?' }} to {{ $order->target?->name_en ?? '?' }}, {{ $order->quantityLabel() }}</small></div><span class="status {{ $chip[0] }}"><i class="fa-solid {{ $chip[1] }}"></i>{{ $chip[2] }}</span><span class="risk-due {{ $minutes < 180 ? 'critical' : 'warn' }}"><i class="fa-regular fa-clock"></i><b data-countdown>{{ intdiv($minutes, 60) }}h {{ $minutes % 60 }}m</b></span></li>
        @endforeach
      </ul>
    </section>
  </div>
</div>

<!-- Orders table + linguists -->
@if ($canViewOrders)
<div class="row g-3 g-xl-4">
  <div class="col-12">
    <section class="ad-card ad-card-flush" aria-labelledby="ordersTitle">
      <div class="ad-card-head pad">
        <div><h2 id="ordersTitle">Recent orders</h2><p class="ad-card-sub" id="ordersSub"></p></div>
        <div class="table-tools">
          <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" class="form-control" id="orderSearch" placeholder="Search orders" aria-label="Search orders"></div>
          <a href="{{ route('admin.orders.index') }}" class="btn btn-ghost-ad btn-sm">View all</a>
        </div>
      </div>
      <div class="tabs-line pad" role="tablist" aria-label="Filter orders">
        <button type="button" class="tab-line active" data-filter="all">All <span>0</span></button>
        <button type="button" class="tab-line" data-filter="new">Unassigned <span>0</span></button>
        <button type="button" class="tab-line" data-filter="progress">In progress <span>0</span></button>
        <button type="button" class="tab-line" data-filter="delivered">Delivered <span>0</span></button>
      </div>
      <div class="bulk-bar" id="bulkBar" hidden>
        <span><strong id="bulkCount">0</strong> selected</span>
        @if ($linguists->isNotEmpty())
        <button type="button" class="btn btn-sm btn-light-ad" data-bulk="assign"><i class="fa-solid fa-user-plus"></i>Assign linguist</button>
        @endif
        <button type="button" class="btn btn-sm btn-light-ad" data-bulk="export"><i class="fa-solid fa-download"></i>Export</button>
        <button type="button" class="btn btn-sm btn-light-ad" data-bulk="clear"><i class="fa-solid fa-xmark"></i>Clear</button>
      </div>
      <div class="table-responsive-ad">
        <table class="ad-table" id="ordersTable">
          <thead>
            <tr>
              <th scope="col" class="col-check"><input type="checkbox" class="form-check-input" id="checkAll" aria-label="Select all orders"></th>
              <th scope="col">Order</th>
              <th scope="col">Customer</th>
              <th scope="col">Languages</th>
              <th scope="col" class="text-end">Amount</th>
              <th scope="col">Status</th>
              <th scope="col">Due</th>
              <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      <div class="tbl-empty" id="ordersEmpty" hidden><i class="fa-regular fa-folder-open"></i><p>No orders match this view.</p></div>
      <div class="tbl-foot pad">
        <small id="ordersCount"></small>
        <nav aria-label="Orders pages"><ul class="pagination pagination-sm ad-pager mb-0" id="ordersPager"></ul></nav>
      </div>
    </section>
  </div>

</div>
@endif

<!-- Linguists, activity, reviews, system -->
<div class="row g-3 g-xl-4">
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="lingTitle">
      <div class="ad-card-head"><div><h2 id="lingTitle">Linguist workload</h2><p class="ad-card-sub">Pages assigned against weekly capacity</p></div>@can('linguists.view')<a href="{{ route('admin.linguists.index') }}" class="ad-link">Manage</a>@endcan</div>
      @if ($workload === [])
      <div class="tbl-empty"><i class="fa-solid fa-user-check"></i><p>No approved linguists yet.</p></div>
      @endif
      <ul class="ling-list list-unstyled" id="lingList">
        @foreach ($workload as $row)
          @php
              $l = $row['linguist'];
              $full = $row['capacity'] > 0 && $row['used'] >= $row['capacity'];
              $pct = $row['capacity'] > 0 ? min(100, round($row['used'] / $row['capacity'] * 100)) : 0;
          @endphp
        <li class="ling"><span class="ling-av"><span class="o-av" aria-hidden="true">{{ $initials($l->fullName()) }}</span><span class="presence @if ($l->is_available) on @endif" title="{{ $l->is_available ? 'Available' : 'Not available' }}"></span></span>
          <span class="ling-name">{{ $l->fullName() }}<small>{{ $row['languages'] }}</small></span>
          <span class="ling-load @if ($full) full @endif">{{ $row['used'] }} / {{ $row['capacity'] }}@if ($full) <i class="fa-solid fa-circle-exclamation" title="At capacity"></i>@endif</span>
          <span class="ling-track"><span class="@if ($full) full @endif" style="width:{{ $pct }}%"></span></span></li>
        @endforeach
      </ul>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="actTitle">
      <div class="ad-card-head"><div><h2 id="actTitle">Recent activity</h2></div>@can('activity_logs.view')<a href="{{ route('admin.activity-logs.index') }}" class="ad-link">Activity log</a>@endcan</div>
      @if ($activity->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-clock"></i><p>No activity yet.</p></div>
      @endif
      <ol class="activity list-unstyled">
        @foreach ($activity as $log)
        <li><span class="act-dot"><i class="fa-solid {{ $log->category->icon() }}"></i></span><div><p>{{ $log->description }}</p><time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->timezone($tz)->format('M j, Y H:i') }}">{{ $log->created_at->diffForHumans() }} · {{ $log->causerName() }}</time></div></li>
        @endforeach
      </ol>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="revTitle">
      <div class="ad-card-head"><div><h2 id="revTitle">Latest reviews</h2></div><span class="rating-chip"><i class="fa-solid fa-star"></i>{{ $reviews['rating'] !== null ? number_format($reviews['rating'], 1) : '—' }}</span></div>
      @if ($reviews['items']->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-star"></i><p>No reviews yet.</p></div>
      @endif
      <ul class="rev-list list-unstyled">
        @foreach ($reviews['items'] as $review)
        <li><span class="o-av" aria-hidden="true">{{ $initials($review->author_name) }}</span><div><div class="rev-top"><strong>@can('customers.view')<a href="{{ route('admin.reviews.show', $review) }}">{{ $review->author_name }}</a>@else{{ $review->author_name }}@endcan</strong><span class="stars-sm" aria-label="{{ $review->rating }} out of 5 stars">@for ($i = 1; $i <= 5; $i++)<i class="fa-{{ $i <= $review->rating ? 'solid' : 'regular' }} fa-star"></i>@endfor</span></div><p>{{ Str::limit($review->body, 90) }}</p>@if ($review->reply === null && $review->rating < 5)<span class="rev-flag">Needs reply</span>@endif</div></li>
        @endforeach
      </ul>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="sysTitle">
      <div class="ad-card-head"><div><h2 id="sysTitle">System status</h2></div>@if ($system['problems'] === 0)<span class="status s-done"><i class="fa-solid fa-circle-check"></i>All systems normal</span>@else<span class="status s-late"><i class="fa-solid fa-triangle-exclamation"></i>{{ $system['problems'] }} {{ $system['problems'] === 1 ? 'needs' : 'need' }} attention</span>@endif</div>
      <ul class="sys-list list-unstyled">
        @foreach ($system['checks'] as $check)
        <li><span><i class="fa-solid {{ $check['icon'] }}"></i>{{ $check['label'] }}</span>@if ($check['state'] === 'ok')<span class="sys-ok"><i class="fa-solid fa-circle-check"></i>{{ $check['text'] }}</span>@elseif ($check['state'] === 'warn')<span class="sys-warn"><i class="fa-solid fa-triangle-exclamation"></i>{{ $check['text'] }}</span>@else<span class="sys-ok muted"><i class="fa-solid fa-circle-minus"></i>{{ $check['text'] }}</span>@endif</li>
        @endforeach
      </ul>
    </section>
  </div>
</div>
<script type="application/json" id="dashData">@json($initial)</script>
@endsection

@if ($canViewOrders && $linguists->isNotEmpty())
@push('modals')
<div class="modal fade" id="bulkAssignModal" tabindex="-1" aria-labelledby="bulkAssignTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content ad-card" id="bulkAssignForm" novalidate>
      <div class="ad-card-head">
        <div><h2 id="bulkAssignTitle">Assign linguist</h2><p class="ad-card-sub">Offer <strong data-bulk-count>0</strong> selected orders. Each uses its own language pair, page count and deadline, at the linguist's rate.</p></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <label class="form-label" for="bulkLinguist">Linguist</label>
      <select class="form-select" id="bulkLinguist" name="linguist_id" required>
        <option value="">Choose a linguist</option>
        @foreach ($linguists as $l)
        <option value="{{ $l->id }}">{{ $l->fullName() }}{{ $l->is_available ? '' : ' (not available)' }}</option>
        @endforeach
      </select>
      <div class="invalid-feedback" data-bulk-error></div>
      <div class="d-flex justify-content-end gap-2 mt-3">
        <button type="button" class="btn btn-ghost-ad btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-sm btn-brand"><i class="fa-solid fa-user-plus"></i>Send offers</button>
      </div>
    </form>
  </div>
</div>
@endpush
@endif
