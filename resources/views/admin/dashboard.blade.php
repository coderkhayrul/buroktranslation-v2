@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
{{-- Dashboard markup from _admin_design/index.html. Figures are demo data drawn by admin.js until the reporting phase. --}}
<div class="page-head">
  <div>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb ad-crumb">
        <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}" aria-label="Dashboard"><i class="fa-solid fa-house"></i></a></li>
        <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
      </ol>
    </nav>
    <h1 class="page-title"><span id="greeting">Hello</span>, {{ Str::before($admin->name, ' ') }}</h1>
    <p class="page-sub">Here's how Burok Translation is doing. <span id="rangeNote">Last 30 days</span> compared with the period before.</p>
  </div>
  <div class="page-tools">
    <div class="seg" role="group" aria-label="Date range">
      <button type="button" class="seg-btn" data-range="today">Today</button>
      <button type="button" class="seg-btn" data-range="7d">7 days</button>
      <button type="button" class="seg-btn active" data-range="30d" aria-pressed="true">30 days</button>
      <button type="button" class="seg-btn" data-range="12m">12 months</button>
    </div>
    <button type="button" class="btn btn-ghost-ad" id="exportCsv"><i class="fa-solid fa-download"></i><span>Export</span></button>
  </div>
</div>

<!-- attention banner -->
<div class="ad-alert" id="dueAlert" role="alert">
  <span class="ad-alert-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
  <p><strong>3 orders are due in less than 3 hours</strong> and are still in review. Check the deadlines list below.</p>
  <a href="#atRisk" class="btn btn-sm btn-alert">Review now</a>
  <button type="button" class="ad-alert-close" aria-label="Dismiss"><i class="fa-solid fa-xmark"></i></button>
</div>

<!-- KPI cards -->
<div class="row g-3 g-xl-4 kpi-row" id="kpis">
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
  <div class="mini"><i class="fa-regular fa-clock"></i><div><strong data-mini="turnaround">18.4 h</strong><small>Average turnaround</small></div></div>
  <div class="mini"><i class="fa-solid fa-user-check"></i><div><strong data-mini="linguists">212</strong><small>Active linguists</small></div></div>
  <div class="mini"><i class="fa-solid fa-star"></i><div><strong data-mini="rating">4.9</strong><small>Customer rating</small></div></div>
  <div class="mini"><i class="fa-solid fa-headset"></i><div><strong data-mini="tickets">6</strong><small>Open tickets</small></div></div>
  <div class="mini"><i class="fa-solid fa-users"></i><div><strong data-mini="customers">1,284</strong><small>New customers</small></div></div>
</div>

<!-- Revenue chart + service mix -->
<div class="row g-3 g-xl-4">
  <div class="col-xl-8">
    <section class="ad-card" aria-labelledby="trendTitle">
      <div class="ad-card-head">
        <div>
          <h2 id="trendTitle">Revenue over time</h2>
          <p class="ad-card-sub" id="trendSub">Daily revenue, last 30 days</p>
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
        <div><h2 id="mixTitle">Revenue by service</h2><p class="ad-card-sub" id="mixSub">Last 30 days</p></div>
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
      <ul class="hbars list-unstyled" id="pipeline"></ul>
    </section>
  </div>
  <div class="col-md-6 col-xl-4">
    <section class="ad-card" aria-labelledby="pairsTitle">
      <div class="ad-card-head"><div><h2 id="pairsTitle">Top language pairs</h2><p class="ad-card-sub" id="pairsSub">By orders, last 30 days</p></div><a href="#" class="ad-link">All languages</a></div>
      <ul class="hbars list-unstyled" id="pairs"></ul>
    </section>
  </div>
  <div class="col-xl-4" id="atRisk">
    <section class="ad-card" aria-labelledby="riskTitle">
      <div class="ad-card-head"><div><h2 id="riskTitle">Deadlines at risk</h2><p class="ad-card-sub">Due in the next 6 hours</p></div><span class="count-chip critical">5</span></div>
      <ul class="risk-list list-unstyled" id="riskList">
        <li data-due="95"><div class="risk-main"><strong>BT-482913</strong><small>Arabic to English, 1 page</small></div><span class="status s-review"><i class="fa-solid fa-user-check"></i>In review</span><span class="risk-due critical"><i class="fa-regular fa-clock"></i><b data-countdown>1h 35m</b></span></li>
        <li data-due="130"><div class="risk-main"><strong>BT-482877</strong><small>Spanish to English, 3 pages</small></div><span class="status s-progress"><i class="fa-solid fa-language"></i>Translating</span><span class="risk-due critical"><i class="fa-regular fa-clock"></i><b data-countdown>2h 10m</b></span></li>
        <li data-due="170"><div class="risk-main"><strong>BT-482860</strong><small>Bengali to English, 2 pages</small></div><span class="status s-review"><i class="fa-solid fa-user-check"></i>In review</span><span class="risk-due critical"><i class="fa-regular fa-clock"></i><b data-countdown>2h 50m</b></span></li>
        <li data-due="250"><div class="risk-main"><strong>BT-482841</strong><small>Farsi to English, 1 page</small></div><span class="status s-new"><i class="fa-solid fa-user-slash"></i>Unassigned</span><span class="risk-due warn"><i class="fa-regular fa-clock"></i><b data-countdown>4h 10m</b></span></li>
        <li data-due="330"><div class="risk-main"><strong>BT-482819</strong><small>Ukrainian to English, 2 pages</small></div><span class="status s-progress"><i class="fa-solid fa-language"></i>Translating</span><span class="risk-due warn"><i class="fa-regular fa-clock"></i><b data-countdown>5h 30m</b></span></li>
      </ul>
    </section>
  </div>
</div>

<!-- Orders table + linguists -->
<div class="row g-3 g-xl-4">
  <div class="col-12">
    <section class="ad-card ad-card-flush" aria-labelledby="ordersTitle">
      <div class="ad-card-head pad">
        <div><h2 id="ordersTitle">Recent orders</h2><p class="ad-card-sub" id="ordersSub"></p></div>
        <div class="table-tools">
          <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" class="form-control" id="orderSearch" placeholder="Search orders" aria-label="Search orders"></div>
          <a href="#" class="btn btn-ghost-ad btn-sm">View all</a>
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
        <button type="button" class="btn btn-sm btn-light-ad" data-bulk="assign"><i class="fa-solid fa-user-plus"></i>Assign linguist</button>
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
        <nav aria-label="Orders pages"><ul class="pagination pagination-sm ad-pager mb-0"><li class="page-item disabled"><span class="page-link"><i class="fa-solid fa-chevron-left"></i></span></li><li class="page-item active"><span class="page-link">1</span></li><li class="page-item"><a class="page-link" href="#">2</a></li><li class="page-item"><a class="page-link" href="#">3</a></li><li class="page-item"><a class="page-link" href="#" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></a></li></ul></nav>
      </div>
    </section>
  </div>

</div>

<!-- Linguists, activity, reviews, system -->
<div class="row g-3 g-xl-4">
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="lingTitle">
      <div class="ad-card-head"><div><h2 id="lingTitle">Linguist workload</h2><p class="ad-card-sub">Pages assigned against weekly capacity</p></div><a href="#" class="ad-link">Manage</a></div>
      <ul class="ling-list list-unstyled" id="lingList"></ul>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="actTitle">
      <div class="ad-card-head"><div><h2 id="actTitle">Recent activity</h2></div><a href="#" class="ad-link">Activity log</a></div>
      <ol class="activity list-unstyled">
        <li><span class="act-dot"><i class="fa-solid fa-file-circle-check"></i></span><div><p><strong>Elena M.</strong> delivered <strong>BT-482790</strong> to Sofia R.</p><time>8 min ago</time></div></li>
        <li><span class="act-dot"><i class="fa-solid fa-user-plus"></i></span><div><p><strong>Daniel B.</strong> assigned <strong>BT-482841</strong> to Leila A.</p><time>22 min ago</time></div></li>
        <li><span class="act-dot"><i class="fa-solid fa-ticket"></i></span><div><p><strong>Tanvir H.</strong> created promo code <strong>SPRING15</strong></p><time>1 hour ago</time></div></li>
        <li><span class="act-dot"><i class="fa-solid fa-rotate-left"></i></span><div><p><strong>System</strong> refunded $44.00 for late delivery on <strong>BT-481102</strong></p><time>3 hours ago</time></div></li>
        <li><span class="act-dot"><i class="fa-solid fa-pen-nib"></i></span><div><p><strong>Lucía F.</strong> published "UK student visa: the document checklist"</p><time>Yesterday</time></div></li>
      </ol>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="revTitle">
      <div class="ad-card-head"><div><h2 id="revTitle">Latest reviews</h2></div><span class="rating-chip"><i class="fa-solid fa-star"></i>4.9</span></div>
      <ul class="rev-list list-unstyled">
        <li><img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=80&h=80&fit=crop" alt="Arif H." width="38" height="38"><div><div class="rev-top"><strong>Arif H.</strong><span class="stars-sm" aria-label="5 out of 5 stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span></div><p>Six pages of transcripts and every course name was correct.</p></div></li>
        <li><img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=80&h=80&fit=crop" alt="Leila M." width="38" height="38"><div><div class="rev-top"><strong>Leila M.</strong><span class="stars-sm" aria-label="5 out of 5 stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span></div><p>Fixed a spelling in 20 minutes, free of charge.</p></div></li>
        <li><img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=80&h=80&fit=crop" alt="Kenji T." width="38" height="38"><div><div class="rev-top"><strong>Kenji T.</strong><span class="stars-sm" aria-label="4 out of 5 stars"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-regular fa-star"></i></span></div><p>Copies arrived early. Checkout could be a little simpler.</p><span class="rev-flag">Needs reply</span></div></li>
      </ul>
    </section>
  </div>
  <div class="col-lg-6 col-xxl-3">
    <section class="ad-card" aria-labelledby="sysTitle">
      <div class="ad-card-head"><div><h2 id="sysTitle">System status</h2></div><span class="status s-done"><i class="fa-solid fa-circle-check"></i>All systems normal</span></div>
      <ul class="sys-list list-unstyled">
        <li><span><i class="fa-solid fa-globe"></i>Website</span><span class="sys-ok"><i class="fa-solid fa-circle-check"></i>99.98% uptime</span></li>
        <li><span><i class="fa-solid fa-credit-card"></i>Payments</span><span class="sys-ok"><i class="fa-solid fa-circle-check"></i>Operational</span></li>
        <li><span><i class="fa-solid fa-envelope"></i>Email delivery</span><span class="sys-ok"><i class="fa-solid fa-circle-check"></i>Operational</span></li>
        <li><span><i class="fa-solid fa-layer-group"></i>Job queue</span><span class="sys-warn"><i class="fa-solid fa-triangle-exclamation"></i>42 jobs waiting</span></li>
        <li><span><i class="fa-solid fa-database"></i>Last backup</span><span class="sys-ok"><i class="fa-solid fa-circle-check"></i>Today, 03:00</span></li>
      </ul>
    </section>
  </div>
</div>
@endsection
