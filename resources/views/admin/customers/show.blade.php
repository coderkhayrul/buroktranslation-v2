@extends('layouts.admin')

@section('title', $customer->fullName())

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $suspended = $customer->isSuspended();
    $business = $customer->businessAccount;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $customer->fullName(),
      'sub' => $customer->account_type->label().' account · joined '.$customer->created_at->timezone($tz)->format('M j, Y'),
      'crumbs' => ['Customers' => route('admin.customers.index'), $customer->fullName() => null],
  ])

  @include('admin.partials.flash', ['keys' => ['status', 'reason']])

  <div class="row g-3 kpi-row mb-3">
    <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></span><span class="kpi-label">Orders</span></div><div class="kpi-value">{{ number_format($stats['orders']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-spinner"></i></span><span class="kpi-label">Open now</span></div><div class="kpi-value">{{ number_format($stats['open']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-dollar-sign"></i></span><span class="kpi-label">Paid</span></div><div class="kpi-value">{{ $money($stats['paid_cents']) }}</div></div></div>
    <div class="col-6 col-xl-3"><div class="kpi"><div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-rotate-left"></i></span><span class="kpi-label">Refunded</span></div><div class="kpi-value">{{ $money($stats['refunded_cents']) }}</div></div></div>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="cuOrders">
        <div class="ad-card-head pad">
          <div>
            <h2 id="cuOrders">Order history</h2>
            <p class="ad-card-sub">{{ number_format($orders->total()) }} {{ \Illuminate\Support\Str::plural('order', $orders->total()) }}@if ($stats['last_order_at']) · last {{ \Illuminate\Support\Carbon::parse($stats['last_order_at'])->timezone($tz)->format('M j, Y') }}@endif</p>
          </div>
        </div>
        @if ($orders->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-inbox"></i><p>No orders yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead>
              <tr>
                <th scope="col">Order</th>
                <th scope="col">Service</th>
                <th scope="col" class="text-end">Total</th>
                <th scope="col">Payment</th>
                <th scope="col">Status</th>
                <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($orders as $order)
              <tr>
                <td class="cell-main">
                  @can('orders.view')<a href="{{ route('admin.orders.show', $order) }}" class="o-id">{{ $order->number }}<small>{{ $order->created_at->timezone($tz)->format('M j, Y') }}</small></a>
                  @else<span class="o-id">{{ $order->number }}<small>{{ $order->created_at->timezone($tz)->format('M j, Y') }}</small></span>@endcan
                </td>
                <td class="cell-inline">{{ $order->service_type->label() }}<small class="d-block muted">{{ $order->pairLabel() }} · {{ $order->quantityLabel() }}</small></td>
                <td class="num">{{ $money($order->total_cents) }}</td>
                <td class="cell-inline"><span class="status {{ $order->payment_status->badge() }}">{{ $order->payment_status->label() }}</span></td>
                <td class="cell-inline"><span class="status {{ $order->status->badge() }}"><i class="fa-solid {{ $order->status->icon() }}"></i>{{ $order->status->label() }}</span></td>
                <td class="col-act">@can('orders.view')<a href="{{ route('admin.orders.show', $order) }}" class="row-menu" aria-label="Open order {{ $order->number }}"><i class="fa-solid fa-chevron-right"></i></a>@endcan</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="tbl-foot pad">
          <small>Showing {{ $orders->firstItem() ?? 0 }}–{{ $orders->lastItem() ?? 0 }} of {{ $orders->total() }}</small>
          {{ $orders->links('partials.admin.pagination') }}
        </div>
        @endif
      </section>

      @if ($customer->reviews->isNotEmpty())
      <section class="ad-card h-auto mt-3" aria-labelledby="cuReviews">
        <div class="ad-card-head p-0 mb-3"><h2 id="cuReviews">Reviews</h2></div>
        <ul class="sys-list list-unstyled">
          @foreach ($customer->reviews as $review)
            <li>
              <span>@can('customers.view')<a href="{{ route('admin.reviews.show', $review) }}">{{ $review->title }}</a>@endcan<small class="d-block muted">{{ $review->order?->number }} · {{ str_repeat('★', $review->rating) }}</small></span>
              <span class="text-end"><span class="status {{ $review->status->badge() }}">{{ $review->status->label() }}</span></span>
            </li>
          @endforeach
        </ul>
      </section>
      @endif
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="cuProfile">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="cuProfile">Profile</h2>
          <span class="status {{ $customer->status->badge() }}">{{ $customer->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Email</span><span class="text-end">{{ $customer->email }}<small class="d-block muted">{{ $customer->email_verified_at ? 'Confirmed' : 'Not confirmed' }}</small></span></li>
          <li><span>Phone</span><span class="text-end">{{ $customer->phone ?: '—' }}</span></li>
          @if ($customer->ship_address_line)
          <li><span>Shipping address</span><span class="text-end">{{ $customer->ship_address_line }}<small class="d-block muted">{{ trim($customer->ship_postal_code.' '.$customer->ship_city) }}{{ $customer->ship_country ? ', '.$customer->ship_country : '' }}</small></span></li>
          @endif
          <li><span>Newsletter</span><span class="text-end">{{ $customer->newsletter_opt_in ? 'Subscribed' : 'No' }}</span></li>
          <li><span>Last sign-in</span><span class="text-end">{{ $customer->last_login_at?->timezone($tz)->format('M j, Y g:i A') ?? 'Never' }}</span></li>
          @if ($business && \App\Models\BusinessAccount::enabled())
          <li><span>Business</span><span class="text-end">@can('customers.view')<a href="{{ route('admin.business-accounts.show', $business) }}">{{ $business->name }}</a>@endcan<small class="d-block muted">{{ $customer->team_role?->label() }}</small></span></li>
          @endif
        </ul>
      </section>

      @can('manage', $customer)
      <section class="ad-card h-auto mt-3" aria-labelledby="cuStatus">
        <div class="ad-card-head p-0 mb-1"><h2 id="cuStatus">{{ $suspended ? 'Restore account' : 'Suspend account' }}</h2></div>
        <p class="ad-card-sub mb-3">{{ $suspended ? 'They can sign in and order again.' : 'They are signed out and can’t sign in. Their orders keep going.' }}</p>
        <form method="POST" action="{{ route('admin.customers.status', $customer) }}" class="ad-form" novalidate data-busy data-confirm="{{ $suspended ? 'Restore '.$customer->email.'?' : 'Suspend '.$customer->email.'? They are signed out right away.' }}">
          @csrf
          @method('PATCH')
          <input type="hidden" name="status" value="{{ $suspended ? 'active' : 'suspended' }}">
          @unless ($suspended)
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'reason', 'label' => 'Reason', 'col' => 'col-12', 'optional' => true, 'hint' => 'For the activity log. The customer doesn’t see it.', 'attrs' => ['maxlength' => 500]])
          </div>
          @endunless
          <div class="ad-form-actions">
            <button type="submit" class="btn {{ $suspended ? 'btn-brand' : 'btn-danger-ad' }}"><i class="fa-solid {{ $suspended ? 'fa-user-check' : 'fa-user-lock' }}"></i>{{ $suspended ? 'Restore account' : 'Suspend account' }}</button>
          </div>
        </form>
      </section>
      @endcan
    </div>
  </div>
@endsection
