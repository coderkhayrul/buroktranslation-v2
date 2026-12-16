@extends('layouts.admin')

@section('title', 'Payments')

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
    $query = fn (array $change): array => array_filter([...['q' => $filters['q'], 'status' => $filters['status'], 'gateway' => $filters['gateway']], ...$change]);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Payments',
      'sub' => 'Every payment attempt, by card, PayPal or bank transfer. Bank transfers are confirmed here by hand.',
      'crumbs' => ['Finance' => null, 'Payments' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="payTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="payTitle">Transactions</h2>
        <p class="ad-card-sub">{{ number_format($payments->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.payments.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order, email or reference" aria-label="Search payments" maxlength="100"></div>
        <select name="gateway" class="form-select" aria-label="Filter by method" onchange="this.form.submit()">
          <option value="">Any method</option>
          @foreach ($gateways as $gateway)
            <option value="{{ $gateway->value }}" @selected($filters['gateway'] === $gateway->value)>{{ $gateway->label() }}</option>
          @endforeach
        </select>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if ($filters['q'] || $filters['gateway'])<a href="{{ route('admin.payments.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      <a href="{{ route('admin.payments.index', $query(['status' => null])) }}" class="tab-line @if (! $filters['status']) active @endif" @if (! $filters['status']) aria-current="page" @endif>All <span>{{ $counts['all'] }}</span></a>
      @foreach ($statuses as $status)
        @php $active = $filters['status'] === $status->value; @endphp
        <a href="{{ route('admin.payments.index', $query(['status' => $status->value])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $status->label() }} <span>{{ $counts[$status->value] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($payments->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-credit-card"></i><p>No payments match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Customer</th>
            <th scope="col">Method</th>
            <th scope="col" class="text-end">Amount</th>
            <th scope="col">Status</th>
            <th scope="col">Date</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($payments as $payment)
          <tr>
            @php $payer = $payment->order ? [$payment->order->customer_name, $payment->order->customer_email] : [$payment->invoice?->billed_to['company'] ?? $payment->invoice?->billed_to['name'], $payment->invoice?->billed_to['email']]; @endphp
            <td class="cell-main"><a href="{{ route('admin.payments.show', $payment) }}" class="o-id">{{ $payment->reference() }}</a></td>
            <td><span class="o-cust"><span class="o-av" aria-hidden="true">{{ \Illuminate\Support\Str::of((string) $payer[0])->explode(' ')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span><span><strong>{{ $payer[0] }}</strong><small>{{ $payer[1] }}</small></span></span></td>
            <td class="cell-inline"><span class="muted"><i class="{{ str_starts_with($payment->gateway->icon(), 'fa-brands') ? $payment->gateway->icon() : 'fa-solid '.$payment->gateway->icon() }} me-1"></i>{{ $payment->gateway->label() }}@if ($payment->mode === \App\Enums\GatewayMode::Sandbox)<span class="system-chip ms-1">Test</span>@endif</span></td>
            <td class="num">
              <strong>{{ $money($payment->amount_cents) }}</strong>
              @if ($payment->refunded_cents > 0)<small class="d-block muted">−{{ $money($payment->refunded_cents) }} refunded</small>@endif
            </td>
            <td class="cell-inline"><span class="status {{ $payment->status->badge() }}"><i class="fa-solid {{ $payment->status->icon() }}"></i>{{ $payment->status->label() }}</span></td>
            <td class="cell-inline"><span class="muted" title="{{ $payment->created_at->timezone($tz)->format('M j, Y g:i A') }}">{{ $payment->created_at->timezone($tz)->format('M j, Y') }}</span></td>
            <td class="col-act"><a href="{{ route('admin.payments.show', $payment) }}" class="row-menu" aria-label="Open payment for {{ $payment->reference() }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $payments->firstItem() ?? 0 }}–{{ $payments->lastItem() ?? 0 }} of {{ $payments->total() }}</small>
      {{ $payments->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
