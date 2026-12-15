@extends('layouts.admin')

@section('title', 'Quotes')

@php
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = ['' => 'All'] + collect(\App\Enums\QuoteStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Quotes',
      'sub' => 'Custom prices sent to customers. Accepting and paying a quote creates the order.',
      'crumbs' => ['Orders' => route('admin.orders.index'), 'Quotes' => null],
      'actionsView' => 'admin.quotes.partials.actions-index',
  ])

  @include('admin.partials.flash')

  <section class="ad-card ad-card-flush" aria-labelledby="qtTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="qtTitle">{{ $tabs[$filters['status'] ?? ''] ?? 'All' }} quotes</h2>
        <p class="ad-card-sub">{{ number_format($quotes->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.quotes.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Reference, name or email" aria-label="Search quotes" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.quotes.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      @foreach ($tabs as $key => $label)
        @php $active = (string) $filters['status'] === (string) $key; @endphp
        <a href="{{ route('admin.quotes.index', array_filter(['status' => $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key === '' ? 'all' : $key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($quotes->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-file-invoice"></i><p>No quotes here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Quote</th>
            <th scope="col">Work</th>
            <th scope="col">Valid until</th>
            <th scope="col" class="text-end">Total</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($quotes as $quote)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.quotes.show', $quote) }}" class="o-id">{{ $quote->reference }}<small>{{ $quote->customer_name }}</small></a></td>
            <td class="cell-inline">{{ $quote->service_type->label() }}<small class="d-block muted">{{ $quote->pairLabel() }} · {{ $quote->quantityLabel() }}</small></td>
            <td class="cell-inline"><span class="{{ $quote->isExpired() ? 'text-danger' : 'muted' }}">{{ $quote->valid_until->format('M j, Y') }}</span>@if ($quote->isExpired())<small class="d-block text-danger">Expired</small>@endif</td>
            <td class="num">{{ $money($quote->total_cents) }}</td>
            <td class="cell-inline"><span class="status {{ $quote->status->badge() }}">{{ $quote->status->label() }}</span>@if ($quote->order)<small class="d-block muted">{{ $quote->order->number }}</small>@endif</td>
            <td class="col-act"><a href="{{ route('admin.quotes.show', $quote) }}" class="row-menu" aria-label="Open quote {{ $quote->reference }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $quotes->firstItem() ?? 0 }}–{{ $quotes->lastItem() ?? 0 }} of {{ $quotes->total() }}</small>
      {{ $quotes->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
