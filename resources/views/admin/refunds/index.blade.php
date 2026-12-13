@extends('layouts.admin')

@section('title', 'Refunds')

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Refunds',
      'sub' => 'Requests waiting for a decision, and every refund sent. Open a request to approve (in full or in part) or reject it.',
      'crumbs' => ['Finance' => null, 'Refunds' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="refTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="refTitle">{{ $filters['status'] === 'requested' ? 'Waiting for a decision' : 'All refunds' }}</h2>
        <p class="ad-card-sub">{{ $filters['status'] === 'requested' ? 'Oldest first.' : 'Newest first.' }}</p>
      </div>
      <form method="GET" action="{{ route('admin.refunds.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order or customer" aria-label="Search refunds" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.refunds.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      <a href="{{ route('admin.refunds.index', array_filter(['q' => $filters['q']])) }}" class="tab-line @if (! $filters['status']) active @endif" @if (! $filters['status']) aria-current="page" @endif>All <span>{{ $counts['all'] }}</span></a>
      @foreach ($statuses as $status)
        @php $active = $filters['status'] === $status->value; @endphp
        <a href="{{ route('admin.refunds.index', array_filter(['status' => $status->value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $status->label() }} <span>{{ $counts[$status->value] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($refunds->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-rotate-left"></i><p>No refunds match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Reason</th>
            <th scope="col">Requested by</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col">Status</th>
            <th scope="col">Date</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($refunds as $refund)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.refunds.show', $refund) }}" class="o-id">{{ $refund->order->number }}<small>{{ $refund->order->customer_name }}</small></a></td>
            <td class="cell-main wrap"><span class="muted">{{ \Illuminate\Support\Str::limit($refund->reason, 80) }}</span></td>
            <td class="cell-inline"><span class="muted">{{ $refund->requesterName() }}</span></td>
            <td class="num"><strong>{{ $money($refund->amount_cents) }}</strong><small class="d-block muted">of {{ $money($refund->payment->amount_cents) }}</small></td>
            <td class="cell-inline"><span class="status {{ $refund->status->badge() }}"><i class="fa-solid {{ $refund->status->icon() }}"></i>{{ $refund->status->label() }}</span></td>
            <td class="cell-inline"><span class="muted">{{ $refund->created_at->timezone($tz)->format('M j, Y') }}</span></td>
            <td class="col-act"><a href="{{ route('admin.refunds.show', $refund) }}" class="row-menu" aria-label="Open refund for {{ $refund->order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $refunds->firstItem() ?? 0 }}–{{ $refunds->lastItem() ?? 0 }} of {{ $refunds->total() }}</small>
      {{ $refunds->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
