@extends('layouts.admin')

@section('title', 'Quote '.$quote->reference)

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $Q = \App\Enums\QuoteStatus::class;
    $editable = in_array($quote->status, [$Q::Draft, $Q::Sent], true);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $quote->reference.' · '.$quote->customer_name,
      'sub' => $quote->service_type->label().' · '.$quote->pairLabel().' · '.$quote->quantityLabel(),
      'crumbs' => ['Orders' => route('admin.orders.index'), 'Quotes' => route('admin.quotes.index'), $quote->reference => null],
  ])

  @include('admin.partials.flash', ['keys' => ['quote', 'valid_until']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="qtPrice">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="qtPrice">Price</h2>
          <span class="status {{ $quote->isExpired() ? 's-late' : $quote->status->badge() }}">{{ $quote->isExpired() ? 'Expired' : $quote->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          @foreach ($quote->lines as $line)
            <li><span>{{ $line['label'] }}</span><span class="text-end">{{ $money((int) $line['amount_cents']) }}</span></li>
          @endforeach
          <li><span><strong>Total</strong></span><span class="text-end"><strong>{{ $money($quote->total_cents) }}</strong></span></li>
        </ul>
        @if ($quote->message)
          <h3 class="h6 mt-4">Message to the customer</h3>
          <p class="mb-0" style="white-space: pre-line;">{{ $quote->message }}</p>
        @endif

        @can('manage', $quote)
          @if ($editable)
            <div class="d-flex flex-wrap gap-2 mt-4">
              <form method="POST" action="{{ route('admin.quotes.send', $quote) }}" data-confirm="{{ $quote->status === $Q::Sent ? 'Send the quote again? The earlier link stops working.' : 'Email this quote to '.$quote->customer_email.'?' }}">
                @csrf
                <button type="submit" class="btn btn-brand"><i class="fa-solid fa-paper-plane"></i>{{ $quote->status === $Q::Sent ? 'Send again' : 'Send to customer' }}</button>
              </form>
              <a href="{{ route('admin.quotes.edit', $quote) }}" class="btn btn-ghost-ad"><i class="fa-solid fa-pen"></i>Edit</a>
              @if ($quote->shipping_method === null)
                <form method="POST" action="{{ route('admin.quotes.convert', $quote) }}" data-confirm="Create the order now? Use this when the customer accepted by email or phone. They still pay from their quote link.">
                  @csrf
                  <button type="submit" class="btn btn-ghost-ad"><i class="fa-solid fa-cart-plus"></i>Convert to order</button>
                </form>
              @endif
              <form method="POST" action="{{ route('admin.quotes.cancel', $quote) }}" data-confirm="Cancel this quote? Its link stops working.">
                @csrf
                <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-ban"></i>Cancel quote</button>
              </form>
            </div>
          @endif
        @endcan
      </section>

      @if ($quote->request)
        <section class="ad-card h-auto mt-3" aria-labelledby="qtRequest">
          <div class="ad-card-head p-0 mb-3"><h2 id="qtRequest">Customer request</h2></div>
          <p class="mb-0" style="white-space: pre-line;">{{ $quote->request }}</p>
        </section>
      @endif

      <section class="ad-card h-auto mt-3" aria-labelledby="qtFiles">
        <div class="ad-card-head p-0 mb-3"><h2 id="qtFiles">Documents</h2></div>
        @if ($quote->files->isEmpty())
          <p class="muted mb-0">No documents.</p>
        @else
          <ul class="sys-list list-unstyled">
            @foreach ($quote->files as $file)
              <li>
                <span><i class="fa-solid fa-file-lines me-1"></i>{{ $file->name }}<small class="d-block muted">{{ number_format($file->size / 1024) }} KB</small></span>
                <span class="text-end text-nowrap">
                  <a href="{{ route('admin.quote-files.download', $file) }}" class="btn btn-ghost-ad btn-sm" aria-label="Download {{ $file->name }}"><i class="fa-solid fa-download"></i></a>
                  @if ($editable)
                    @can('manage', $quote)
                    <form method="POST" action="{{ route('admin.quote-files.destroy', $file) }}" class="d-inline" data-confirm="Remove {{ $file->name }}?">
                      @csrf @method('DELETE')
                      <button type="submit" class="btn btn-ghost-ad btn-sm" aria-label="Remove {{ $file->name }}"><i class="fa-solid fa-trash-can"></i></button>
                    </form>
                    @endcan
                  @endif
                </span>
              </li>
            @endforeach
          </ul>
        @endif
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="qtDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="qtDetails">Details</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Customer</span><span class="text-end">{{ $quote->customer_name }}<small class="d-block muted">{{ $quote->customer_email }}@if ($quote->customer_phone) · {{ $quote->customer_phone }}@endif</small></span></li>
          <li><span>Work</span><span class="text-end">{{ $quote->service_type->label() }}<small class="d-block muted">{{ $quote->pairLabel() }} · {{ $quote->quantityLabel() }}</small></span></li>
          <li><span>Delivery</span><span class="text-end">{{ $quote->turnaround_hours }} hours after payment{{ $quote->rush ? ' (rush)' : '' }}</span></li>
          @php $extras = array_filter(['Notarization' => $quote->notarization && ! $quote->apostille, 'Apostille' => $quote->apostille, 'Printed copy ('.$quote->shipping_method?->label().')' => $quote->shipping_method !== null]); @endphp
          @if ($extras)<li><span>Add-ons</span><span class="text-end">{{ implode(', ', array_keys($extras)) }}</span></li>@endif
          <li><span>Valid until</span><span class="text-end {{ $quote->isExpired() ? 'text-danger' : '' }}">{{ $quote->valid_until->format('M j, Y') }}</span></li>
          <li><span>Created</span><span class="text-end">{{ $quote->created_at->timezone($tz)->format('M j, Y g:i A') }}<small class="d-block muted">by {{ $quote->creator?->name ?? 'an admin' }}</small></span></li>
          @if ($quote->sent_at)<li><span>Sent</span><span class="text-end">{{ $quote->sent_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @if ($quote->accepted_at)<li><span>Accepted</span><span class="text-end">{{ $quote->accepted_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @if ($quote->order)
            <li><span>Order</span><span class="text-end"><a href="{{ route('admin.orders.show', $quote->order) }}">{{ $quote->order->number }}</a><small class="d-block muted">{{ $quote->order->status->label() }}</small></span></li>
          @endif
        </ul>
      </section>
    </div>
  </div>
@endsection
