@extends('layouts.account')

@section('title', 'Payments & Invoices | Burok Translation')

@section('account')
@php
  use App\Services\Pricing\Money;
  $tz = config('app.display_timezone', 'UTC');
  $date = fn ($at): string => $at ? $at->timezone($tz)->format('M j, Y') : '—';
  $nothingDue = $pendingOrders->isEmpty() && $openQuotes->isEmpty() && $openInvoices->isEmpty();
  $refundPill = fn ($status): string => match ($status) {
      \App\Enums\RefundStatus::Succeeded => 'is-done',
      \App\Enums\RefundStatus::Rejected, \App\Enums\RefundStatus::Failed => 'is-bad',
      default => 'is-warn',
  };
  $paymentPill = fn ($status): string => match ($status) {
      \App\Enums\PaymentStatus::Succeeded => 'is-done',
      \App\Enums\PaymentStatus::Failed, \App\Enums\PaymentStatus::Cancelled => 'is-bad',
      default => 'is-warn',
  };
@endphp

<div class="acc-head">
  <div>
    <h1>Payments &amp; invoices</h1>
    <p>Pay what is due, download invoices and follow your refunds.</p>
  </div>
</div>

{{-- What is due --}}
<section class="acc-card is-flush" aria-labelledby="due">
  <div class="acc-card-head"><div><h2 id="due">To pay</h2><p>Orders and quotes waiting for payment, and open monthly invoices.</p></div></div>

  @if ($nothingDue)
    <div class="acc-empty">
      <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
      <h3>You're all paid up</h3>
      <p>Nothing is waiting for payment right now.</p>
    </div>
  @else
    <div class="acc-table-wrap mt-3">
      <table class="acc-table">
        <thead><tr><th scope="col">For</th><th scope="col">Date</th><th scope="col" class="num">Amount</th><th scope="col" class="num"><span class="visually-hidden">Pay</span></th></tr></thead>
        <tbody>
          @foreach ($openInvoices as $invoice)
          <tr>
            <td>
              <strong>Invoice {{ $invoice->number }}</strong><br>
              <small class="text-muted">Monthly invoice · due {{ $date($invoice->due_at) }}</small>
              @if ($invoice->due_at && $invoice->due_at->isPast())<span class="acc-pill is-bad ms-1">Overdue</span>@endif
            </td>
            <td>{{ $date($invoice->issued_at) }}</td>
            <td class="num"><strong>{{ Money::display((int) $invoice->outstanding_cents) }}</strong></td>
            <td class="num">
              <div class="d-flex gap-2 justify-content-end flex-wrap">
                <a href="{{ route('account.invoices.pdf', $invoice) }}" class="btn btn-outline-ink btn-sm-acc"><i class="fa-solid fa-file-pdf"></i> PDF</a>
                @include('account.partials.pay-select', ['action' => route('account.invoices.pay', $invoice), 'gateways' => $gateways, 'id' => 'payInv'.$invoice->id])
              </div>
            </td>
          </tr>
          @endforeach

          @foreach ($pendingOrders as $order)
          <tr>
            <td>
              <a href="{{ route('account.orders.show', $order) }}"><strong>Order {{ $order->number }}</strong></a><br>
              <small class="text-muted">{{ $order->payments->isNotEmpty() ? 'Waiting for your bank transfer' : 'Not paid yet' }}</small>
            </td>
            <td>{{ $date($order->created_at) }}</td>
            <td class="num"><strong>{{ Money::display($order->total_cents) }}</strong></td>
            <td class="num">@include('account.partials.pay-select', ['action' => route('account.orders.pay', $order), 'gateways' => $gateways, 'id' => 'payOrd'.$order->id])</td>
          </tr>
          @endforeach

          @foreach ($openQuotes as $quote)
          <tr>
            <td>
              <strong>Quote {{ $quote->reference }}</strong><br>
              <small class="text-muted">Valid until {{ $date($quote->valid_until) }}</small>
            </td>
            <td>{{ $date($quote->sent_at) }}</td>
            <td class="num"><strong>{{ Money::display($quote->total_cents) }}</strong></td>
            <td class="num"><a href="{{ route('account.quotes.show', $quote) }}" class="btn btn-brand btn-sm-acc">Review &amp; pay</a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</section>

{{-- Invoices --}}
<section class="acc-card is-flush" aria-labelledby="invoices">
  <div class="acc-card-head"><div><h2 id="invoices">Invoices</h2><p>PDF invoices for your paid orders{{ (\App\Models\BusinessAccount::enabled() && auth('web')->user()->businessAccount) ? ' and monthly company invoices' : '' }}.</p></div></div>
  @if ($invoices->isEmpty())
    <div class="acc-empty"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i><h3>No invoices yet</h3><p>An invoice is created as soon as an order is paid.</p></div>
  @else
    <div class="acc-table-wrap mt-3">
      <table class="acc-table">
        <thead><tr><th scope="col">Invoice</th><th scope="col">Issued</th><th scope="col">Status</th><th scope="col" class="num">Total</th><th scope="col" class="num"><span class="visually-hidden">Download</span></th></tr></thead>
        <tbody>
          @foreach ($invoices as $invoice)
          <tr>
            <td><strong>{{ $invoice->number }}</strong><br><small class="text-muted">{{ $invoice->order ? 'Order '.$invoice->order->number : 'Monthly invoice' }}</small></td>
            <td>{{ $date($invoice->issued_at) }}</td>
            <td><span class="acc-pill {{ $invoice->status === \App\Enums\InvoiceStatus::Paid ? 'is-done' : 'is-warn' }}">{{ $invoice->status->label() }}</span></td>
            <td class="num"><strong>{{ Money::display($invoice->total_cents) }}</strong></td>
            <td class="num"><a href="{{ route('account.invoices.pdf', $invoice) }}" class="btn btn-outline-ink btn-sm-acc" aria-label="Download invoice {{ $invoice->number }} as PDF"><i class="fa-solid fa-download"></i> PDF</a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @if ($invoices->hasPages())<div class="acc-pager">{{ $invoices->links('pagination::bootstrap-5') }}</div>@endif
  @endif
</section>

<div class="row g-4">
  {{-- Payment history --}}
  <div class="col-xl-7">
    <section class="acc-card is-flush" aria-labelledby="history">
      <div class="acc-card-head"><h2 id="history">Payment history</h2></div>
      @if ($payments->isEmpty())
        <div class="acc-empty"><i class="fa-solid fa-credit-card" aria-hidden="true"></i><h3>No payments yet</h3><p>Your card, PayPal and bank payments will show here.</p></div>
      @else
        <div class="acc-table-wrap mt-3">
          <table class="acc-table">
            <thead><tr><th scope="col">For</th><th scope="col">Method</th><th scope="col">Status</th><th scope="col" class="num">Amount</th></tr></thead>
            <tbody>
              @foreach ($payments as $payment)
              <tr>
                <td><strong>{{ $payment->reference() }}</strong><br><small class="text-muted">{{ $date($payment->paid_at ?? $payment->created_at) }}</small></td>
                <td>{{ $payment->gateway->label() }}</td>
                <td><span class="acc-pill {{ $paymentPill($payment->status) }}">{{ $payment->status->label() }}</span></td>
                <td class="num"><strong>{{ Money::display($payment->amount_cents) }}</strong></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if ($payments->hasPages())<div class="acc-pager">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
      @endif
    </section>
  </div>

  {{-- Refunds --}}
  <div class="col-xl-5">
    <section class="acc-card" aria-labelledby="refunds">
      <div class="acc-card-head"><div><h2 id="refunds">Refunds</h2><p>Refunds go back to the card or account you paid with.</p></div></div>
      @if ($refunds->isEmpty())
        <p class="text-muted mb-0">No refunds. If something went wrong with an order, <a href="{{ url('/contact') }}">contact us</a>.</p>
      @else
        <dl class="acc-dl">
          @foreach ($refunds as $refund)
          <div>
            <dt><a href="{{ route('account.orders.show', $refund->order) }}">{{ $refund->order->number }}</a><br><small>{{ $date($refund->created_at) }}</small></dt>
            <dd>−{{ Money::display($refund->amount_cents) }}<br><span class="acc-pill {{ $refundPill($refund->status) }}">{{ $refund->status->label() }}</span></dd>
          </div>
          @endforeach
        </dl>
      @endif
    </section>
  </div>
</div>
@endsection
