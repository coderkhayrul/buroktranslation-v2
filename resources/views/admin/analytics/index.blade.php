@extends('layouts.admin')

@section('title', 'Analytics')

@php
    $icons = ['revenue' => 'fa-dollar-sign', 'orders' => 'fa-cart-shopping', 'aov' => 'fa-receipt', 'conversion' => 'fa-file-signature', 'ontime' => 'fa-clock'];
    $periodName = match ($range->unit()) { 'hour' => 'Hour', 'week' => 'Week', 'month' => 'Month', default => 'Day' };

    // Trend chart (revenue bars), drawn here so the page works without JavaScript.
    $W = 800; $H = 260; $padL = 56; $padR = 8; $padT = 12; $padB = 28;
    $iw = $W - $padL - $padR; $ih = $H - $padT - $padB; $n = max(1, count($series));
    $peak = max(1, max(array_column($series, 'revenue_cents') ?: [0]) / 100);
    $mag = 10 ** floor(log10($peak)); $f = $peak / $mag;
    $axisMax = ($f <= 1 ? 1 : ($f <= 2 ? 2 : ($f <= 2.5 ? 2.5 : ($f <= 5 ? 5 : 10)))) * $mag;
    $step = $iw / $n; $bw = max(3, min(28, $step - 2));
    $every = (int) ceil($n / 8);
    $axisLabel = fn (float $v): string => '$'.($v >= 1000 ? rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'k' : number_format($v));
    $totalRevenue = array_sum(array_column($series, 'revenue_cents'));
    $totalOrders = array_sum(array_column($series, 'orders'));
    $pairMax = max(1, max(array_column($pairs, 'orders') ?: [0]));
    $colors = ['var(--series-1)', 'var(--series-2)', 'var(--series-3)'];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Analytics',
      'sub' => $range->label().' compared with the period before.',
      'crumbs' => ['Analytics' => null],
      'actionsView' => 'admin.analytics.partials.actions',
  ])

  <div class="row g-3 g-xl-4 kpi-row" id="analyticsKpis">
    @foreach ($kpis as $key => $kpi)
    <div class="col-6 col-lg-4 col-xxl">
      <div class="kpi" data-kpi="{{ $key }}">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid {{ $icons[$key] }}"></i></span><span class="kpi-label">{{ $kpi['label'] }}</span></div>
        <div class="kpi-value">{{ $kpi['value'] }}</div>
        <div class="kpi-foot">
          @if ($kpi['delta'] === null)
          <span class="delta">—<small>vs previous</small></span>
          @else
          <span @class(['delta', 'up' => $kpi['delta'] >= 0, 'down' => $kpi['delta'] < 0])><i class="fa-solid fa-arrow-{{ $kpi['delta'] >= 0 ? 'up' : 'down' }}"></i>{{ $kpi['delta'] >= 0 ? '+' : '−' }}{{ number_format(abs($kpi['delta']), 1) }}{{ $kpi['unit'] }}<small>vs previous</small></span>
          @endif
        </div>
        <p class="ad-card-sub mb-0 mt-2">{{ $kpi['hint'] }}</p>
      </div>
    </div>
    @endforeach
  </div>

  <div class="row g-3 g-xl-4">
    <div class="col-xl-8">
      <section class="ad-card" aria-labelledby="anTrend">
        <div class="ad-card-head">
          <div><h2 id="anTrend">Revenue over time</h2><p class="ad-card-sub">{{ $periodName === 'Day' ? 'Daily' : ($periodName === 'Hour' ? 'Hourly' : $periodName.'ly') }}, {{ Str::lower($range->label()) }}</p></div>
        </div>
        <div class="trend-total"><strong>{{ $money($totalRevenue) }}</strong><span class="ad-card-sub">{{ number_format($totalOrders) }} {{ Str::plural('order', $totalOrders) }}</span></div>
        <div class="chart" role="img" aria-label="Revenue {{ Str::lower($range->label()) }}, total {{ $money($totalRevenue) }}">
          <svg viewBox="0 0 {{ $W }} {{ $H }}" aria-hidden="true">
            <g class="grid">
              @for ($g = 0; $g <= 4; $g++)
              <line x1="{{ $padL }}" x2="{{ $W - $padR }}" y1="{{ $padT + $ih - $ih * $g / 4 }}" y2="{{ $padT + $ih - $ih * $g / 4 }}"></line>
              @endfor
            </g>
            <g class="axis">
              @for ($g = 0; $g <= 4; $g++)
              <text x="{{ $padL - 10 }}" y="{{ $padT + $ih - $ih * $g / 4 + 4 }}" text-anchor="end">{{ $axisLabel($axisMax * $g / 4) }}</text>
              @endfor
              @foreach ($series as $i => $bucket)
                @if ($i % $every === 0)
                <text x="{{ round($padL + $step * $i + $step / 2, 1) }}" y="{{ $H - 8 }}" text-anchor="middle">{{ Str::after($bucket['label'], 'Week of ') }}</text>
                @endif
              @endforeach
            </g>
            @foreach ($series as $i => $bucket)
              @php
                  $value = max(0, $bucket['revenue_cents'] / 100);
                  $bh = $value / $axisMax * $ih; $bx = $padL + $step * $i + ($step - $bw) / 2; $by = $padT + $ih - $bh;
              @endphp
              <rect class="c-bar" x="{{ round($bx, 1) }}" y="{{ round($by, 1) }}" width="{{ round($bw, 1) }}" height="{{ round($bh, 1) }}" rx="{{ min(4, $bw / 2) }}"><title>{{ $bucket['label'] }}: {{ $money($bucket['revenue_cents']) }}, {{ $bucket['orders'] }} {{ Str::plural('order', $bucket['orders']) }}</title></rect>
            @endforeach
          </svg>
        </div>
        <details class="chart-table">
          <summary>View as table</summary>
          <div class="table-responsive">
            <table class="table table-sm">
              <thead><tr><th scope="col">{{ $periodName }}</th><th scope="col" class="text-end">Orders</th><th scope="col" class="text-end">Revenue</th><th scope="col" class="text-end">Avg. order</th><th scope="col" class="text-end">Delivered</th><th scope="col" class="text-end">On time</th></tr></thead>
              <tbody>
                @foreach ($series as $bucket)
                <tr><td>{{ $bucket['label'] }}</td><td class="text-end">{{ number_format($bucket['orders']) }}</td><td class="text-end">{{ $money($bucket['revenue_cents']) }}</td><td class="text-end">{{ $bucket['orders'] > 0 ? $money(intdiv($bucket['revenue_cents'], $bucket['orders']), 2) : '—' }}</td><td class="text-end">{{ number_format($bucket['delivered']) }}</td><td class="text-end">{{ number_format($bucket['on_time']) }}</td></tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </details>
      </section>
    </div>

    <div class="col-xl-4">
      <section class="ad-card" aria-labelledby="anServices">
        <div class="ad-card-head"><div><h2 id="anServices">Revenue by service</h2><p class="ad-card-sub">{{ $range->label() }}</p></div></div>
        <div class="mix-bar" role="img" aria-label="Revenue split by service">
          @foreach ($services as $i => $service)
            @if ($service['share'] > 0)
            <span style="width: {{ $service['share'] }}%; background: {{ $colors[$i % 3] }}" title="{{ $service['label'] }}: {{ $money($service['revenue_cents']) }} ({{ number_format($service['share'], 0) }}%)"></span>
            @endif
          @endforeach
        </div>
        <ul class="mix-legend list-unstyled">
          @foreach ($services as $i => $service)
          <li><span class="sw" style="background: {{ $colors[$i % 3] }}"></span><span class="nm">{{ $service['label'] }}</span><span class="vl">{{ $money($service['revenue_cents']) }}</span><span class="pc">{{ number_format($service['share'], 0) }}%</span></li>
          @endforeach
        </ul>
        <div class="table-responsive mt-3">
          <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Service</th><th scope="col" class="text-end">Orders</th><th scope="col" class="text-end">Volume</th><th scope="col" class="text-end">Avg. order</th></tr></thead>
            <tbody>
              @foreach ($services as $service)
              <tr><td>{{ Str::before($service['label'], ' translation') }}</td><td class="text-end">{{ number_format($service['orders']) }}</td><td class="text-end">{{ number_format($service['quantity']) }} {{ $service['unit'] }}</td><td class="text-end">{{ $service['orders'] > 0 ? $money(intdiv($service['revenue_cents'], $service['orders']), 2) : '—' }}</td></tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
    </div>
  </div>

  <div class="row g-3 g-xl-4">
    <div class="col-xl-6">
      <section class="ad-card" aria-labelledby="anPairs">
        <div class="ad-card-head"><div><h2 id="anPairs">Top language pairs</h2><p class="ad-card-sub">By paid orders, {{ Str::lower($range->label()) }}</p></div></div>
        @if ($pairs === [])
        <div class="tbl-empty"><i class="fa-regular fa-chart-bar"></i><p>No paid orders in this period.</p></div>
        @else
        <ul class="hbars list-unstyled">
          @foreach ($pairs as $pair)
          <li><span class="hb-name">{{ $pair['label'] }}</span><span class="hb-val">{{ number_format($pair['orders']) }} · {{ $money($pair['revenue_cents']) }}</span><div class="hb-track"><span style="width: {{ round($pair['orders'] / $pairMax * 100, 1) }}%"></span></div></li>
          @endforeach
        </ul>
        @endif
      </section>
    </div>
    <div class="col-xl-6">
      <section class="ad-card" aria-labelledby="anFunnel">
        <div class="ad-card-head"><div><h2 id="anFunnel">Quotes and delivery</h2><p class="ad-card-sub">{{ $range->label() }}</p></div></div>
        <ul class="sys-list list-unstyled">
          <li><span><i class="fa-solid fa-paper-plane"></i>Quotes sent</span><span class="text-end">{{ number_format($quotes['sent']) }}</span></li>
          <li><span><i class="fa-solid fa-circle-check"></i>Quotes accepted</span><span class="text-end">{{ number_format($quotes['accepted']) }}</span></li>
          <li><span><i class="fa-solid fa-file-signature"></i>Quote to order</span><span class="text-end">{{ $kpis['conversion']['value'] }}</span></li>
          <li><span><i class="fa-solid fa-truck"></i>Orders delivered</span><span class="text-end">{{ number_format(array_sum(array_column($series, 'delivered'))) }}</span></li>
          <li><span><i class="fa-solid fa-clock"></i>Delivered on time</span><span class="text-end">{{ $kpis['ontime']['value'] }}</span></li>
          <li><span><i class="fa-solid fa-receipt"></i>Average order value</span><span class="text-end">{{ $kpis['aov']['value'] }}</span></li>
        </ul>
        @can('orders.view')
        <a href="{{ route('admin.quotes.index') }}" class="btn btn-ghost-ad btn-sm mt-3">View quotes</a>
        @endcan
      </section>
    </div>
  </div>
@endsection
