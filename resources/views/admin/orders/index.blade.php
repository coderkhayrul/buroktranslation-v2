@extends('layouts.admin')

@section('title', 'Orders')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = ['all' => 'All orders', 'unassigned' => 'Unassigned', 'in-progress' => 'In progress', 'due-today' => 'Due today', 'completed' => 'Completed', 'cancelled' => 'Cancelled'];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Orders',
      'sub' => 'Every order, from payment to delivery.',
      'crumbs' => ['Orders' => null],
  ])

  @include('admin.partials.flash')

  <section class="ad-card ad-card-flush" aria-labelledby="ordTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="ordTitle">{{ $tabs[$filters['tab']] }}</h2>
        <p class="ad-card-sub">{{ number_format($orders->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.orders.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order number, name or email" aria-label="Search orders" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.orders.index', ['tab' => $filters['tab']]) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter orders">
      @foreach ($tabs as $key => $label)
        @php $active = $filters['tab'] === $key; @endphp
        <a href="{{ route('admin.orders.index', array_filter(['tab' => $key === 'all' ? null : $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($orders->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-inbox"></i><p>No orders here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Service</th>
            <th scope="col">Linguist</th>
            <th scope="col">Due</th>
            <th scope="col" class="text-end">Total</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($orders as $order)
          @php $linguist = $order->assignments->first()?->linguist; @endphp
          <tr>
            <td class="cell-main"><a href="{{ route('admin.orders.show', $order) }}" class="o-id">{{ $order->number }}<small>{{ $order->customer_name }}</small></a></td>
            <td class="cell-inline">{{ $order->service_type->label() }}<small class="d-block muted">{{ $order->pairLabel() }} · {{ $order->quantityLabel() }}@if ($order->rush) · Rush @endif</small></td>
            <td class="cell-inline">@if ($linguist){{ $linguist->fullName() }}@elseif ($order->status->isOpen())<span class="status s-late">Unassigned</span>@else<span class="muted">—</span>@endif</td>
            <td class="cell-inline">
              @if ($order->due_at)
                <span class="{{ $order->isOverdue() ? 'text-danger' : 'muted' }}">{{ $order->due_at->timezone($tz)->format('M j, g:i A') }}</span>@if ($order->isOverdue())<small class="d-block text-danger">Overdue</small>@endif
              @else
                <span class="muted">—</span>
              @endif
            </td>
            <td class="num">{{ $money($order->total_cents) }}</td>
            <td class="cell-inline"><span class="status {{ $order->status->badge() }}"><i class="fa-solid {{ $order->status->icon() }}"></i>{{ $order->status->label() }}</span></td>
            <td class="col-act"><a href="{{ route('admin.orders.show', $order) }}" class="row-menu" aria-label="Open order {{ $order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }}</small>
      {{ $orders->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
