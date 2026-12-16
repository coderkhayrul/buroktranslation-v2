@extends('layouts.admin')

@section('title', 'Payment for '.$payment->reference())

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
    $order = $payment->order;
    $bank = $payment->gateway === \App\Enums\PaymentGateway::BankTransfer;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Payment for '.$payment->reference(),
      'sub' => $payment->gateway->label().' · '.$money($payment->amount_cents),
      'crumbs' => ['Payments' => route('admin.payments.index'), $payment->reference() => null],
  ])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="payDetails">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="payDetails">Payment</h2>
          <span class="status {{ $payment->status->badge() }}"><i class="fa-solid {{ $payment->status->icon() }}"></i>{{ $payment->status->label() }}</span>
        </div>

        @if ($payment->failure_reason)
          <div class="ad-flash {{ $payment->status === \App\Enums\PaymentStatus::NeedsReview ? 'error' : 'warn' }} mb-3" role="alert"><i class="fa-solid fa-triangle-exclamation"></i><p>{{ $payment->failure_reason }}</p></div>
        @endif

        <ul class="sys-list list-unstyled">
          <li><span>Amount</span><span class="text-end"><strong>{{ $money($payment->amount_cents) }}</strong> {{ $payment->currency }}</span></li>
          @if ($payment->refunded_cents > 0)<li><span>Refunded</span><span class="text-end">{{ $money($payment->refunded_cents) }}</span></li>@endif
          <li><span>Method</span><span class="text-end">{{ $payment->gateway->label() }} <span class="muted">· {{ $payment->mode->label() }}</span></span></li>
          <li><span>Started</span><span class="text-end">{{ $payment->created_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>
          @if ($payment->paid_at)<li><span>Paid</span><span class="text-end">{{ $payment->paid_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @if ($payment->gateway_reference)<li><span>{{ $bank ? 'Customer reference' : 'Gateway reference' }}</span><span class="text-end"><code class="log-event">{{ $payment->gateway_reference }}</code></span></li>@endif
          @if ($payment->gateway_payment_id)<li><span>{{ $bank ? 'Bank reference' : 'Transaction ID' }}</span><span class="text-end"><code class="log-event">{{ $payment->gateway_payment_id }}</code></span></li>@endif
          @if ($payment->verified_at)
            <li><span>Verified by</span><span class="text-end">{{ $payment->verifiedBy?->name ?? 'Removed admin' }} · {{ $payment->verified_at->timezone($tz)->format('M j, Y g:i A') }}@if ($payment->verification_note)<small class="d-block muted">{{ $payment->verification_note }}</small>@endif</span></li>
          @endif
          <li><span>Payment ID</span><span class="text-end"><code class="log-event">{{ $payment->uuid }}</code></span></li>
        </ul>
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="payRefunds">
        <div class="ad-card-head p-0 mb-2">
          <h2 id="payRefunds">Refunds</h2>
          @if ($payment->status === \App\Enums\PaymentStatus::Succeeded)<span class="muted">{{ $money($refundable) }} left to refund</span>@endif
        </div>
        @forelse ($payment->refunds as $refund)
          <div class="d-flex justify-content-between align-items-start py-2 border-top">
            <div>
              <a href="{{ route('admin.refunds.show', $refund) }}"><strong>{{ $money($refund->amount_cents) }}</strong></a>
              <small class="d-block muted">{{ $refund->reason }}</small>
              <small class="muted">{{ $refund->created_at->timezone($tz)->format('M j, Y') }} · requested by {{ $refund->requesterName() }}</small>
            </div>
            <span class="status {{ $refund->status->badge() }}"><i class="fa-solid {{ $refund->status->icon() }}"></i>{{ $refund->status->label() }}</span>
          </div>
        @empty
          <p class="muted mb-0">No refunds.</p>
        @endforelse
      </section>
    </div>

    <div class="col-lg-5">
      @if ($order === null && $payment->invoice)
      @php $invoice = $payment->invoice; @endphp
      <section class="ad-card h-auto" aria-labelledby="payInvoice">
        <div class="ad-card-head p-0 mb-3"><h2 id="payInvoice">Invoice {{ $invoice->number }}</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Billed to</span><span class="text-end">{{ $invoice->billed_to['company'] ?? $invoice->billed_to['name'] }}<small class="d-block muted">{{ $invoice->billed_to['email'] }}</small></span></li>
          <li><span>Invoice total</span><span class="text-end"><strong>{{ $money($invoice->total_cents) }}</strong></span></li>
          <li><span>Invoice status</span><span class="text-end"><span class="status {{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span></span></li>
          <li><span>Orders</span><span class="text-end">@foreach ($invoice->orders as $billed)<a href="{{ route('admin.orders.show', $billed) }}" class="d-block">{{ $billed->number }}</a>@endforeach</span></li>
          <li><span>Invoice</span><span class="text-end"><a href="{{ route('admin.invoices.show', $invoice) }}">Open invoice</a></span></li>
        </ul>
        <p class="ad-card-sub mt-3 mb-0">Invoice payments cover several orders, so they are refunded by bank transfer outside the refund flow.</p>
      </section>
      @else
      <section class="ad-card h-auto" aria-labelledby="payOrder">
        <div class="ad-card-head p-0 mb-3"><h2 id="payOrder">Order {{ $order->number }}</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Customer</span><span class="text-end">{{ $order->customer_name }}<small class="d-block muted">{{ $order->customer_email }}</small>@if ($order->user?->company_name)<small class="d-block muted">{{ $order->user->company_name }}</small>@endif</span></li>
          <li><span>Service</span><span class="text-end">{{ $order->service_type->label() }}, {{ number_format($order->quantity) }} {{ $order->service_type->unit() }}{{ $order->quantity === 1 ? '' : 's' }}</span></li>
          @if ($order->discount_cents > 0)<li><span>Discount</span><span class="text-end">−{{ $money($order->discount_cents) }}@if ($order->promo_code) <code class="log-event">{{ $order->promo_code }}</code>@endif</span></li>@endif
          <li><span>Order total</span><span class="text-end"><strong>{{ $money($order->total_cents) }}</strong></span></li>
          <li><span>Order status</span><span class="text-end"><span class="status {{ $order->payment_status->badge() }}">{{ $order->payment_status->label() }}</span></span></li>
          @if ($order->invoice)<li><span>Invoice</span><span class="text-end"><a href="{{ route('admin.invoices.show', $order->invoice) }}">{{ $order->invoice->number }}</a></span></li>@endif
        </ul>
      </section>
      @endif

      @can('verify', $payment)
      <section class="ad-card h-auto mt-3" aria-labelledby="payVerify">
        <div class="ad-card-head p-0 mb-1"><h2 id="payVerify">Verify transfer</h2></div>
        <p class="ad-card-sub mb-3">Check your bank statement for <strong>{{ $payment->gateway_reference }}</strong>. The amount must be exactly {{ $money($payment->amount_cents) }}.</p>
        <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="ad-form" novalidate data-busy>
          @csrf
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'amount_received', 'label' => 'Amount received', 'col' => 'col-12', 'type' => 'number', 'prefix' => '$', 'value' => \App\Services\Pricing\Money::format($payment->amount_cents), 'attrs' => ['min' => '0.01', 'step' => '0.01', 'required' => 'required']])
            @include('admin.settings.partials.field', ['name' => 'bank_reference', 'label' => 'Bank reference', 'col' => 'col-12', 'hint' => 'The transaction ID on your statement.', 'attrs' => ['maxlength' => 100, 'required' => 'required', 'autocomplete' => 'off']])
            @include('admin.settings.partials.field', ['name' => 'note', 'label' => 'Note', 'col' => 'col-12', 'optional' => true, 'attrs' => ['maxlength' => 500]])
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Mark as paid</button></div>
        </form>
      </section>
      @endcan

      @can('refund', $payment)
      <section class="ad-card h-auto mt-3" aria-labelledby="payRefund">
        <div class="ad-card-head p-0 mb-1"><h2 id="payRefund">Refund</h2></div>
        <p class="ad-card-sub mb-3">
          @if ($bank)
            Send the money from your bank first, then record it here.
          @else
            Sent to the customer's {{ $payment->gateway === \App\Enums\PaymentGateway::PayPal ? 'PayPal account' : 'card' }} through {{ $payment->gateway->label() }}.
          @endif
        </p>
        @include('admin.partials.flash', ['keys' => ['amount']])
        <form method="POST" action="{{ route('admin.payments.refund', $payment) }}" class="ad-form" novalidate data-busy data-confirm="Refund this amount to the customer? This cannot be undone.">
          @csrf
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'amount', 'label' => 'Amount', 'col' => 'col-12', 'type' => 'number', 'prefix' => '$', 'value' => \App\Services\Pricing\Money::format($refundable), 'hint' => 'Up to '.$money($refundable).'. Lower it for a partial refund.', 'attrs' => ['min' => '0.01', 'max' => \App\Services\Pricing\Money::format($refundable), 'step' => '0.01', 'required' => 'required']])
            @include('admin.settings.partials.field', ['name' => 'reason', 'label' => 'Reason', 'col' => 'col-12', 'attrs' => ['maxlength' => 1000, 'required' => 'required']])
            @if ($bank)
              @include('admin.settings.partials.field', ['name' => 'transfer_reference', 'label' => 'Reference of the transfer you sent', 'col' => 'col-12', 'attrs' => ['maxlength' => 100, 'required' => 'required']])
            @endif
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-rotate-left"></i>Refund</button></div>
        </form>
      </section>
      @endcan
    </div>
  </div>
@endsection
