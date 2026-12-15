@extends('layouts.admin')

@section('title', 'Shipment '.$shipment->order->number)

@php
    $tz = config('app.display_timezone', 'UTC');
    $field = 'admin.settings.partials.field';
    $canManage = auth('admin')->user()->can('manage', $shipment);
    $ro = $canManage ? [] : ['readonly' => 'readonly'];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Shipment for '.$shipment->order->number,
      'sub' => $shipment->method->label().' · '.\App\Services\Pricing\Money::display($shipment->fee_cents).' charged',
      'crumbs' => ['Orders' => route('admin.orders.index'), 'Shipping' => route('admin.shipping.index'), $shipment->order->number => null],
  ])

  @include('admin.partials.flash', ['keys' => ['status', 'tracking_number']])

  <div class="row g-3">
    <div class="col-lg-8">
      <form method="POST" action="{{ route('admin.shipping.update', $shipment) }}" class="ad-card h-auto ad-form" novalidate>
        @csrf @method('PUT')

        <div class="ad-form-section">
          <h3>Courier</h3>
          <div class="row g-3">
            @include($field, ['name' => 'courier', 'label' => 'Courier', 'value' => $shipment->courier, 'col' => 'col-md-4', 'optional' => true, 'attrs' => ['maxlength' => 60, 'placeholder' => 'USPS, FedEx, DHL…'] + $ro])
            @include($field, ['name' => 'tracking_number', 'label' => 'Tracking number', 'value' => $shipment->tracking_number, 'col' => 'col-md-4', 'optional' => true, 'attrs' => ['maxlength' => 80] + $ro])
            @include($field, ['name' => 'tracking_url', 'label' => 'Tracking link', 'type' => 'url', 'value' => $shipment->tracking_url, 'col' => 'col-md-4', 'optional' => true, 'hint' => 'Shown to the customer on the tracking page.', 'attrs' => ['maxlength' => 255, 'placeholder' => 'https://'] + $ro])
            <div class="col-md-6">
              <label class="form-label" for="f_status">Status</label>
              <select class="form-select @error('status') is-invalid @enderror" id="f_status" name="status" @disabled(! $canManage)>
                <option value="">{{ $shipment->status->label() }} (no change)</option>
                @foreach ($next as $status)
                  <option value="{{ $status->value }}" @selected(old('status') === $status->value)>Mark as {{ strtolower($status->label()) }}</option>
                @endforeach
              </select>
              <div class="form-text">Shipping needs the courier and tracking number.</div>
            </div>
            @include($field, ['name' => 'note', 'label' => 'Note', 'value' => $shipment->note, 'col' => 'col-md-6', 'optional' => true, 'hint' => 'For the team.', 'attrs' => ['maxlength' => 500] + $ro])
          </div>
        </div>

        <div class="ad-form-section">
          <h3>Ship to</h3>
          <div class="row g-3">
            @include($field, ['name' => 'recipient_name', 'label' => 'Recipient', 'value' => $shipment->recipient_name, 'col' => 'col-md-6', 'attrs' => ['required' => 'required', 'maxlength' => 150] + $ro])
            @include($field, ['name' => 'address_line', 'label' => 'Street address', 'value' => $shipment->address_line, 'col' => 'col-md-6', 'attrs' => ['required' => 'required', 'maxlength' => 255] + $ro])
            @include($field, ['name' => 'city', 'label' => 'City', 'value' => $shipment->city, 'col' => 'col-md-4', 'attrs' => ['required' => 'required', 'maxlength' => 120] + $ro])
            @include($field, ['name' => 'postal_code', 'label' => 'ZIP / postal code', 'value' => $shipment->postal_code, 'col' => 'col-md-4', 'attrs' => ['required' => 'required', 'maxlength' => 20] + $ro])
            @include($field, ['name' => 'country', 'label' => 'Country', 'value' => $shipment->country, 'col' => 'col-md-4', 'attrs' => ['required' => 'required', 'maxlength' => 80] + $ro])
          </div>
        </div>

        @if ($canManage)
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save shipment</button></div>
        @endif
      </form>
    </div>

    <div class="col-lg-4">
      <section class="ad-card h-auto" aria-labelledby="shOrder">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="shOrder">Order</h2>
          <span class="status {{ $shipment->status->badge() }}"><i class="fa-solid {{ $shipment->status->icon() }}"></i>{{ $shipment->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Order</span><span class="text-end"><a href="{{ route('admin.orders.show', $shipment->order) }}">{{ $shipment->order->number }}</a><small class="d-block muted">{{ $shipment->order->status->label() }}</small></span></li>
          <li><span>Customer</span><span class="text-end">{{ $shipment->order->customer_name }}@if ($shipment->order->customer_phone)<small class="d-block muted">{{ $shipment->order->customer_phone }}</small>@endif</span></li>
          @php $extras = array_filter(['Notarized' => $shipment->order->notarization, 'Apostille' => $shipment->order->apostille]); @endphp
          @if ($extras)<li><span>Include</span><span class="text-end">{{ implode(', ', array_keys($extras)) }}</span></li>@endif
          @if ($shipment->shipped_at)<li><span>Shipped</span><span class="text-end">{{ $shipment->shipped_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
          @if ($shipment->delivered_at)<li><span>Delivered</span><span class="text-end">{{ $shipment->delivered_at->timezone($tz)->format('M j, Y g:i A') }}</span></li>@endif
        </ul>
      </section>
    </div>
  </div>
@endsection
