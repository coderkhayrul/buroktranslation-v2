@extends('layouts.admin')

@section('title', 'Customers')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = \App\Services\Customers\CustomerService::TABS;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Customers',
      'sub' => 'Everyone with a customer account, their orders and their account status.',
      'crumbs' => ['Customers' => null],
  ])

  @include('admin.partials.flash')

  <section class="ad-card ad-card-flush" aria-labelledby="cuTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="cuTitle">{{ $tabs[$filters['tab']] }} customers</h2>
        <p class="ad-card-sub">{{ number_format($customers->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.customers.index') }}" class="filter-bar" role="search">
        @if ($filters['tab'] !== 'all')<input type="hidden" name="tab" value="{{ $filters['tab'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name, email, phone or company" aria-label="Search customers" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.customers.index', array_filter(['tab' => $filters['tab'] === 'all' ? null : $filters['tab']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter customers">
      @foreach ($tabs as $key => $label)
        @continue($key === 'business' && ! \App\Models\BusinessAccount::enabled())
        @php $active = $filters['tab'] === $key; @endphp
        <a href="{{ route('admin.customers.index', array_filter(['tab' => $key === 'all' ? null : $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($customers->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-users"></i><p>No customers here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Customer</th>
            <th scope="col">Account</th>
            <th scope="col" class="text-end">Orders</th>
            <th scope="col" class="text-end">Paid</th>
            <th scope="col">Last order</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($customers as $customer)
          <tr>
            <td><a href="{{ route('admin.customers.show', $customer) }}" class="o-cust"><span class="o-av" aria-hidden="true">{{ mb_strtoupper(mb_substr((string) $customer->first_name, 0, 1).mb_substr((string) $customer->last_name, 0, 1)) }}</span><span><strong>{{ $customer->fullName() }}</strong><small>{{ $customer->email }}</small></span></a></td>
            <td class="cell-inline">{{ $customer->account_type->label() }}@if (\App\Models\BusinessAccount::enabled() && $customer->businessAccount)<small class="d-block muted">{{ $customer->businessAccount->name }}@if ($customer->team_role) · {{ $customer->team_role->label() }}@endif</small>@endif</td>
            <td class="num">{{ number_format($customer->orders_count) }}</td>
            <td class="num">{{ $money((int) $customer->paid_cents) }}</td>
            <td class="cell-inline muted">{{ $customer->last_order_at ? \Illuminate\Support\Carbon::parse($customer->last_order_at)->timezone($tz)->format('M j, Y') : '—' }}</td>
            <td class="cell-inline"><span class="status {{ $customer->status->badge() }}">{{ $customer->status->label() }}</span>@if (! $customer->email_verified_at)<small class="d-block muted">Email not confirmed</small>@endif</td>
            <td class="col-act"><a href="{{ route('admin.customers.show', $customer) }}" class="row-menu" aria-label="Open {{ $customer->fullName() }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $customers->firstItem() ?? 0 }}–{{ $customers->lastItem() ?? 0 }} of {{ $customers->total() }}</small>
      {{ $customers->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
