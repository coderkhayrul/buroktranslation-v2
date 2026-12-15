@extends('layouts.admin')

@section('title', 'Shipping')

@php
    $tz = config('app.display_timezone', 'UTC');
    $tabs = ['' => 'All'] + collect(\App\Enums\ShipmentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Shipping',
      'sub' => 'Printed, notarized and apostilled copies sent by post or courier.',
      'crumbs' => ['Orders' => route('admin.orders.index'), 'Shipping' => null],
  ])

  @include('admin.partials.flash')

  <section class="ad-card ad-card-flush" aria-labelledby="shTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="shTitle">{{ $tabs[$filters['status'] ?? ''] ?? 'All' }} shipments</h2>
        <p class="ad-card-sub">{{ number_format($shipments->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.shipping.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order, name or tracking number" aria-label="Search shipments" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.shipping.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      @foreach ($tabs as $key => $label)
        @php $active = (string) $filters['status'] === (string) $key; @endphp
        <a href="{{ route('admin.shipping.index', array_filter(['status' => $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key === '' ? 'all' : $key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($shipments->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-truck-fast"></i><p>No shipments here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Method</th>
            <th scope="col">Ship to</th>
            <th scope="col">Tracking</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($shipments as $sh)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.shipping.edit', $sh) }}" class="o-id">{{ $sh->order->number }}<small>{{ $sh->order->customer_name }}</small></a></td>
            <td class="cell-inline">{{ $sh->method->label() }}</td>
            <td class="cell-inline">{{ $sh->recipient_name }}<small class="d-block muted">{{ $sh->city }}, {{ $sh->country }}</small></td>
            <td class="cell-inline">@if ($sh->tracking_number){{ $sh->courier }}<small class="d-block muted">{{ $sh->tracking_number }}</small>@else<span class="muted">—</span>@endif</td>
            <td class="cell-inline"><span class="status {{ $sh->status->badge() }}"><i class="fa-solid {{ $sh->status->icon() }}"></i>{{ $sh->status->label() }}</span>@if ($sh->shipped_at)<small class="d-block muted">Shipped {{ $sh->shipped_at->timezone($tz)->format('M j') }}</small>@endif</td>
            <td class="col-act"><a href="{{ route('admin.shipping.edit', $sh) }}" class="row-menu" aria-label="Open shipment for {{ $sh->order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $shipments->firstItem() ?? 0 }}–{{ $shipments->lastItem() ?? 0 }} of {{ $shipments->total() }}</small>
      {{ $shipments->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
