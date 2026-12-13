@extends('layouts.admin')

@section('title', $invoice->number)

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $tz = config('app.display_timezone', 'UTC');
    $monthly = $invoice->type === \App\Enums\InvoiceType::Monthly;
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $invoice->number,
      'sub' => $monthly ? 'Monthly invoice, '.$invoice->period_start->format('F Y') : 'Invoice for order '.$invoice->order?->number,
      'crumbs' => ['Invoices' => route('admin.invoices.index'), $invoice->number => null],
      'actionsView' => 'admin.invoices.partials.actions-show',
  ])

  <div class="row g-3">
    <div class="col-lg-8">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="invLines">
        <div class="ad-card-head pad"><h2 id="invLines">{{ $monthly ? 'Orders' : 'Charges' }}</h2></div>
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Description</th><th scope="col" class="text-end">Amount</th></tr></thead>
            <tbody>
              @foreach ($invoice->lines as $line)
                <tr>
                  <td class="cell-main wrap">{{ $line['description'] }}</td>
                  <td class="num">{{ $line['amount_cents'] < 0 ? '−'.$money(abs($line['amount_cents'])) : $money($line['amount_cents']) }}</td>
                </tr>
              @endforeach
            </tbody>
            <tfoot>
              @if ($invoice->discount_cents > 0)
                <tr><td class="text-end muted">Subtotal</td><td class="text-end">{{ $money($invoice->subtotal_cents) }}</td></tr>
                <tr><td class="text-end muted">Discount</td><td class="text-end">−{{ $money($invoice->discount_cents) }}</td></tr>
              @endif
              <tr><td class="text-end"><strong>Total</strong></td><td class="text-end"><strong>{{ $money($invoice->total_cents) }} {{ $invoice->currency }}</strong></td></tr>
            </tfoot>
          </table>
        </div>
      </section>
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="invMeta">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="invMeta">Details</h2>
          <span class="status {{ $invoice->status->badge() }}">{{ $invoice->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Billed to</span><span class="text-end">{{ $invoice->billed_to['name'] ?? '' }}@if (! empty($invoice->billed_to['company']))<small class="d-block muted">{{ $invoice->billed_to['company'] }}</small>@endif<small class="d-block muted">{{ $invoice->billed_to['email'] ?? '' }}</small></span></li>
          <li><span>Issued</span><span class="text-end">{{ $invoice->issued_at->timezone($tz)->format('M j, Y') }}</span></li>
          @if ($invoice->due_at)<li><span>Due</span><span class="text-end">{{ $invoice->due_at->timezone($tz)->format('M j, Y') }}</span></li>@endif
          @if ($invoice->paid_at)<li><span>Paid</span><span class="text-end">{{ $invoice->paid_at->timezone($tz)->format('M j, Y') }}</span></li>@endif
          @if ($monthly)<li><span>Period</span><span class="text-end">{{ $invoice->period_start->format('M j') }} – {{ $invoice->period_end->format('M j, Y') }}</span></li>@endif
          @if ($invoice->order)
            <li><span>Order</span><span class="text-end">{{ $invoice->order->number }}</span></li>
          @endif
        </ul>
      </section>

      @if ($monthly && $invoice->orders->isNotEmpty())
      <section class="ad-card h-auto mt-3" aria-labelledby="invOrders">
        <div class="ad-card-head p-0 mb-3"><h2 id="invOrders">Orders on this invoice</h2></div>
        <ul class="sys-list list-unstyled">
          @foreach ($invoice->orders as $order)
            <li><span>{{ $order->number }}<small class="d-block muted">{{ $order->created_at->timezone($tz)->format('M j') }}</small></span><span class="text-end">{{ $money($order->total_cents) }}<small class="d-block"><span class="status {{ $order->payment_status->badge() }}">{{ $order->payment_status->label() }}</span></small></span></li>
          @endforeach
        </ul>
      </section>
      @endif
    </div>
  </div>
@endsection
