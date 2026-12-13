@extends('layouts.admin')

@section('title', 'Refund for '.$refund->order->number)

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
    $payment = $refund->payment;
    $bank = $payment->gateway === \App\Enums\PaymentGateway::BankTransfer;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Refund for '.$refund->order->number,
      'sub' => $money($refund->amount_cents).' of '.$money($payment->amount_cents).' · '.$payment->gateway->label(),
      'crumbs' => ['Refunds' => route('admin.refunds.index'), $refund->order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['refund']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="refDetails">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="refDetails">Request</h2>
          <span class="status {{ $refund->status->badge() }}"><i class="fa-solid {{ $refund->status->icon() }}"></i>{{ $refund->status->label() }}</span>
        </div>

        @if ($refund->failure_reason)
          <div class="ad-flash error mb-3" role="alert"><i class="fa-solid fa-triangle-exclamation"></i><p>{{ $refund->failure_reason }}</p></div>
        @endif

        <ul class="sys-list list-unstyled">
          <li><span>Amount</span><span class="text-end"><strong>{{ $money($refund->amount_cents) }}</strong> {{ $refund->currency }}</span></li>
          <li><span>Reason</span><span class="text-end">{{ $refund->reason }}</span></li>
          <li><span>Requested</span><span class="text-end">{{ $refund->created_at->timezone($tz)->format('M j, Y g:i A') }} by {{ $refund->requesterName() }}</span></li>
          @if ($refund->decided_at)
            <li><span>Decided</span><span class="text-end">{{ $refund->decided_at->timezone($tz)->format('M j, Y g:i A') }} by {{ $refund->decidedBy?->name ?? 'Removed admin' }}@if ($refund->decision_note)<small class="d-block muted">{{ $refund->decision_note }}</small>@endif</span></li>
          @endif
          @if ($refund->processed_at)<li><span>Refunded</span><span class="text-end">{{ $refund->processed_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @if ($refund->gateway_reference)<li><span>Reference</span><span class="text-end"><code class="log-event">{{ $refund->gateway_reference }}</code></span></li>@endif
          <li><span>Payment</span><span class="text-end"><a href="{{ route('admin.payments.show', $payment) }}">{{ $money($payment->amount_cents) }} by {{ $payment->gateway->label() }}</a>@if ($payment->refunded_cents > 0)<small class="d-block muted">{{ $money($payment->refunded_cents) }} refunded so far</small>@endif</span></li>
          <li><span>Customer</span><span class="text-end">{{ $refund->order->customer_name }}<small class="d-block muted">{{ $refund->order->customer_email }}</small></span></li>
        </ul>
      </section>
    </div>

    <div class="col-lg-5">
      @can('decide', $refund)
      <section class="ad-card h-auto" aria-labelledby="refApprove">
        <div class="ad-card-head p-0 mb-1"><h2 id="refApprove">Approve</h2></div>
        <p class="ad-card-sub mb-3">
          @if ($bank)
            Send the money from your bank first, then record it here.
          @else
            The refund is sent through {{ $payment->gateway->label() }} straight away.
          @endif
        </p>
        <form method="POST" action="{{ route('admin.refunds.approve', $refund) }}" class="ad-form" novalidate data-busy data-confirm="Refund this amount to the customer? This cannot be undone.">
          @csrf
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'amount', 'label' => 'Amount', 'col' => 'col-12', 'type' => 'number', 'prefix' => '$', 'value' => \App\Services\Pricing\Money::format($refund->amount_cents), 'hint' => 'Lower it for a partial refund. Up to '.$money($refundable).'.', 'attrs' => ['min' => '0.01', 'max' => \App\Services\Pricing\Money::format($refundable), 'step' => '0.01', 'required' => 'required']])
            @if ($bank)
              @include('admin.settings.partials.field', ['name' => 'transfer_reference', 'label' => 'Reference of the transfer you sent', 'col' => 'col-12', 'attrs' => ['maxlength' => 100, 'required' => 'required']])
            @endif
            @include('admin.settings.partials.field', ['name' => 'note', 'label' => 'Note', 'col' => 'col-12', 'optional' => true, 'attrs' => ['maxlength' => 1000]])
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Approve and refund</button></div>
        </form>
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="refReject">
        <div class="ad-card-head p-0 mb-3"><h2 id="refReject">Reject</h2></div>
        <form method="POST" action="{{ route('admin.refunds.reject', $refund) }}" class="ad-form" novalidate data-confirm="Reject this refund request?">
          @csrf
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'note', 'id' => 'f_reject_note', 'label' => 'Why', 'col' => 'col-12', 'attrs' => ['maxlength' => 1000, 'required' => 'required']])
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-ban"></i>Reject</button></div>
        </form>
      </section>
      @endcan

      @can('retry', $refund)
      <section class="ad-card h-auto" aria-labelledby="refRetry">
        <div class="ad-card-head p-0 mb-1"><h2 id="refRetry">Not confirmed yet</h2></div>
        <p class="ad-card-sub mb-3">{{ $payment->gateway->label() }} could not be reached. Sending again is safe: it cannot refund twice.</p>
        <form method="POST" action="{{ route('admin.refunds.retry', $refund) }}" class="ad-form" novalidate data-busy>
          @csrf
          @if ($bank)
            <div class="row g-3">@include('admin.settings.partials.field', ['name' => 'transfer_reference', 'label' => 'Reference of the transfer you sent', 'col' => 'col-12', 'attrs' => ['maxlength' => 100, 'required' => 'required']])</div>
          @endif
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-rotate"></i>Send again</button></div>
        </form>
      </section>
      @endcan
    </div>
  </div>
@endsection
