@extends('layouts.account')

@section('title', 'My Orders | Burok Translation')

@section('account')
@php $me = auth('web')->user(); @endphp
<div class="acc-head">
  <div>
    <h1>My orders</h1>
    <p>
      @if ($me->managesTeam() && $me->businessAccount) Every order placed by your team at {{ $me->businessAccount->name }}.
      @else Open an order to download your files, ask for changes or leave a review. @endif
    </p>
  </div>
  <a href="{{ url('/order') }}" class="btn btn-brand"><i class="fa-solid fa-plus"></i> New order</a>
</div>

<nav class="acc-tabs" aria-label="Filter orders">
  @foreach (\App\Services\Account\AccountOrderService::TABS as $key => $label)
    <a href="{{ route('account.orders.index', $key === 'all' ? [] : ['tab' => $key]) }}" class="@if ($tab === $key) active @endif" @if ($tab === $key) aria-current="page" @endif>{{ $label }}<span>{{ $counts[$key] }}</span></a>
  @endforeach
</nav>

<section class="acc-card is-flush" aria-label="Orders">
  @if ($orders->isEmpty())
    <div class="acc-empty">
      <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
      <h3>{{ $tab === 'all' ? 'No orders yet' : 'No orders here' }}</h3>
      <p>{{ $tab === 'all' ? 'Your translations will show here once you place an order.' : 'Try another filter to see your other orders.' }}</p>
      @if ($tab === 'all')<a href="{{ url('/order') }}" class="btn btn-brand">Start an order</a>@endif
    </div>
  @else
    <ul class="acc-orders">
      @foreach ($orders as $order)
        @include('account.partials.order-row', ['order' => $order, 'showOwner' => $me->managesTeam() && $me->businessAccount])
      @endforeach
    </ul>
    @if ($orders->hasPages())
      <div class="acc-pager">{{ $orders->links('pagination::bootstrap-5') }}</div>
    @endif
  @endif
</section>
@endsection
