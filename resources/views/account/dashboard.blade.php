@extends('layouts.account')

@section('title', 'My Account | Burok Translation')

@section('account')
@php $tz = config('app.display_timezone', 'UTC'); @endphp

<div class="acc-head">
  <div>
    <h1>Hi {{ $customer->first_name }}</h1>
    <p>
      {{ $customer->account_type->label() }} account
      @if (\App\Models\BusinessAccount::enabled() && $customer->businessAccount) for {{ $customer->businessAccount->name }} @endif
      · here is where your translations stand.
    </p>
  </div>
  <a href="{{ url('/order') }}" class="btn btn-brand"><i class="fa-solid fa-plus"></i> Start an order</a>
</div>

<div class="acc-stats">
  <a href="{{ route('account.orders.index', ['tab' => 'active']) }}" class="acc-stat">
    <span class="acc-stat-icon"><i class="fa-solid fa-language"></i></span>
    <div><small>In progress</small><strong>{{ $counts['active'] }}</strong></div>
  </a>
  <a href="{{ route('account.billing') }}" class="acc-stat {{ $counts['payment'] > 0 ? 'is-warn' : '' }}">
    <span class="acc-stat-icon"><i class="fa-solid fa-hourglass-half"></i></span>
    <div><small>Awaiting payment</small><strong>{{ $counts['payment'] }}</strong></div>
  </a>
  <a href="{{ route('account.orders.index', ['tab' => 'completed']) }}" class="acc-stat">
    <span class="acc-stat-icon"><i class="fa-solid fa-file-circle-check"></i></span>
    <div><small>Completed</small><strong>{{ $counts['completed'] }}</strong></div>
  </a>
  <a href="{{ route('account.billing') }}" class="acc-stat is-ink">
    <span class="acc-stat-icon"><i class="fa-solid fa-wallet"></i></span>
    <div><small>To pay</small><strong>{{ \App\Services\Pricing\Money::display($awaiting_cents + $invoices_due_cents) }}</strong></div>
  </a>
</div>

@if ($counts['payment'] > 0 || $invoices_due_cents > 0)
<div class="acc-note is-warn">
  <i class="fa-solid fa-circle-exclamation"></i>
  <p>
    @if ($counts['payment'] > 0) {{ $counts['payment'] === 1 ? '1 order is' : $counts['payment'].' orders are' }} waiting for payment. We start translating as soon as it arrives. @endif
    @if ($invoices_due_cents > 0) Your monthly invoice has {{ \App\Services\Pricing\Money::display($invoices_due_cents) }} left to pay. @endif
    <a href="{{ route('account.billing') }}">Go to Payments &amp; invoices</a>
  </p>
</div>
@endif

<div class="row g-4">
  <div class="col-xl-7">
    <section class="acc-card is-flush" aria-labelledby="activeOrders">
      <div class="acc-card-head">
        <div><h2 id="activeOrders">Active orders</h2><p>Paid orders being worked on, and orders waiting for payment.</p></div>
        <a href="{{ route('account.orders.index') }}">All orders <i class="fa-solid fa-arrow-right"></i></a>
      </div>
      @if ($active->isEmpty())
        <div class="acc-empty">
          <i class="fa-solid fa-language" aria-hidden="true"></i>
          <h3>Nothing in progress</h3>
          <p>Upload your documents and get a certified translation in as little as 24 hours.</p>
          <a href="{{ url('/order') }}" class="btn btn-brand">Start an order</a>
        </div>
      @else
        <ul class="acc-orders mt-3">
          @foreach ($active as $order)
            @include('account.partials.order-row', ['order' => $order, 'showOwner' => $customer->managesTeam() && $customer->businessAccount])
          @endforeach
        </ul>
      @endif
    </section>
  </div>

  <div class="col-xl-5">
    <section class="acc-card" aria-labelledby="recentActivity">
      <div class="acc-card-head"><h2 id="recentActivity">Recent activity</h2></div>
      @if ($activity->isEmpty())
        <p class="text-muted mb-0">Your orders, payments and invoices will show here.</p>
      @else
        <ul class="acc-feed">
          @foreach ($activity as $event)
          <li>
            <span class="acc-feed-icon" aria-hidden="true"><i class="fa-solid {{ $event['icon'] }}"></i></span>
            <div>
              @if ($event['url'])<a href="{{ $event['url'] }}">{{ $event['text'] }}</a>@else<span>{{ $event['text'] }}</span>@endif
              <time datetime="{{ $event['at']->toIso8601String() }}">{{ $event['at']->timezone($tz)->format('M j, Y · g:i A') }}</time>
            </div>
          </li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>
</div>
@endsection
