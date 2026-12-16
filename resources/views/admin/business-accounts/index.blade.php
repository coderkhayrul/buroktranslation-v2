@extends('layouts.admin')

@section('title', 'Business accounts')

@php
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = \App\Services\Customers\BusinessAccountService::TABS;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Business accounts',
      'sub' => 'Companies with a team, their own rates and Net-30 billing.',
      'crumbs' => ['Customers' => route('admin.customers.index'), 'Business accounts' => null],
      'actionsView' => 'admin.business-accounts.partials.actions-index',
  ])

  @include('admin.partials.flash')

  <section class="ad-card ad-card-flush" aria-labelledby="baTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="baTitle">{{ $tabs[$filters['tab']] }} business accounts</h2>
        <p class="ad-card-sub">{{ number_format($accounts->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.business-accounts.index') }}" class="filter-bar" role="search">
        @if ($filters['tab'] !== 'all')<input type="hidden" name="tab" value="{{ $filters['tab'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Company or billing email" aria-label="Search business accounts" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.business-accounts.index', array_filter(['tab' => $filters['tab'] === 'all' ? null : $filters['tab']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter business accounts">
      @foreach ($tabs as $key => $label)
        @php $active = $filters['tab'] === $key; @endphp
        <a href="{{ route('admin.business-accounts.index', array_filter(['tab' => $key === 'all' ? null : $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($accounts->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-building"></i><p>No business accounts here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Company</th>
            <th scope="col">Billing</th>
            <th scope="col">Rates</th>
            <th scope="col" class="text-end">Seats</th>
            <th scope="col" class="text-end">Orders</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($accounts as $account)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.business-accounts.show', $account) }}" class="o-id">{{ $account->name }}<small>{{ $account->owner?->fullName() ?? 'No owner' }}</small></a></td>
            <td class="cell-inline">{{ $account->net_terms ? 'Net-'.$account->net_terms_days : 'Pay per order' }}<small class="d-block muted">{{ $account->billing_email }}</small></td>
            <td class="cell-inline">
              @if ($account->hasCustomRates())
                @if ($account->page_rate_cents !== null){{ $money($account->page_rate_cents) }}/page @endif
                @if ($account->word_rate_micros !== null)<small class="d-block muted">{{ \App\Services\Pricing\Money::displayRate($account->word_rate_micros) }}/word</small>@endif
              @else
                <span class="muted">Standard</span>
              @endif
            </td>
            <td class="num">{{ $account->members_count }} / {{ $account->seat_limit }}</td>
            <td class="num">{{ number_format($account->orders_count) }}<small class="d-block muted">{{ $money((int) $account->paid_cents) }}</small></td>
            <td class="cell-inline"><span class="status {{ $account->status->badge() }}">{{ $account->status->label() }}</span></td>
            <td class="col-act"><a href="{{ route('admin.business-accounts.show', $account) }}" class="row-menu" aria-label="Open {{ $account->name }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $accounts->firstItem() ?? 0 }}–{{ $accounts->lastItem() ?? 0 }} of {{ $accounts->total() }}</small>
      {{ $accounts->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
