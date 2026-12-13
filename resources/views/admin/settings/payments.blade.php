@extends('admin.settings.layout')

@section('settings_title', 'Payment gateways')
@section('settings_sub', 'How customers can pay. Each gateway has its own test (sandbox) and live keys, so switching mode never loses them.')

@php
    $isAvailable = fn (\App\Enums\PaymentGateway $gateway): bool => in_array($gateway, $available, true);
@endphp

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.payments.update') }}" class="ad-form" novalidate>
  @csrf
  @method('PUT')

  {{-- Stripe --}}
  <div class="ad-form-section">
    <h3><i class="fa-solid fa-credit-card me-1"></i> Card payments (Stripe)
      @if ($isAvailable(\App\Enums\PaymentGateway::Stripe))<span class="status s-done ms-1"><i class="fa-solid fa-circle-check"></i>Taking payments</span>@endif
    </h3>
    <p>Customers pay on Stripe's secure checkout page. Card numbers never reach this site.</p>
    <div class="row g-3">
      <div class="col-12">@include('admin.settings.partials.switch', ['name' => 'stripe_enabled', 'label' => 'Accept card payments', 'checked' => $values['stripe_enabled']])</div>
      <div class="col-md-6">
        <label class="form-label" for="f_stripe_mode">Mode</label>
        <select class="form-select @error('stripe_mode') is-invalid @enderror" id="f_stripe_mode" name="stripe_mode" data-show-source>
          @foreach ($modes as $mode)
            <option value="{{ $mode->value }}" @selected(old('stripe_mode', $values['stripe_mode']) === $mode->value)>{{ $mode->label() }}</option>
          @endforeach
        </select>
        <div class="form-text">Sandbox takes test cards only. Switch to Live when you are ready to charge real cards.</div>
      </div>
    </div>

    @foreach ($modes as $mode)
      @php $m = $mode->value; $env = $m === 'live' ? 'live' : 'test'; @endphp
      <div class="row g-3 mt-0" data-show-when="stripe_mode={{ $m }}">
        @include('admin.settings.partials.field', ['name' => "stripe_{$m}_publishable_key", 'label' => 'Publishable key', 'value' => $values["stripe_{$m}_publishable_key"], 'optional' => true, 'hint' => "Starts with pk_{$env}_. Stripe Dashboard → Developers → API keys.", 'attrs' => ['maxlength' => 255, 'spellcheck' => 'false', 'autocomplete' => 'off']])
        @include('admin.settings.partials.secret', ['name' => "stripe_{$m}_secret_key", 'label' => 'Secret key', 'saved' => $saved_secrets["stripe_{$m}_secret_key"], 'hint' => "Starts with sk_{$env}_ (or a restricted rk_{$env}_ key)."])
        @include('admin.settings.partials.secret', ['name' => "stripe_{$m}_webhook_secret", 'label' => 'Webhook signing secret', 'saved' => $saved_secrets["stripe_{$m}_webhook_secret"], 'hint' => 'Starts with whsec_. Shown when you add the webhook below in Stripe.'])
      </div>
    @endforeach

    <div class="row g-3 mt-0">
      <div class="col-12">
        <label class="form-label" for="stripeWebhook">Webhook URL</label>
        <input type="text" class="form-control" id="stripeWebhook" value="{{ $webhooks['stripe'] }}" readonly onfocus="this.select()">
        <div class="form-text">In Stripe, add this endpoint with the events <code>checkout.session.completed</code>, <code>checkout.session.async_payment_succeeded</code>, <code>checkout.session.async_payment_failed</code>, <code>checkout.session.expired</code> and <code>refund.updated</code>.</div>
      </div>
    </div>
  </div>

  {{-- PayPal --}}
  <div class="ad-form-section">
    <h3><i class="fa-brands fa-paypal me-1"></i> PayPal
      @if ($isAvailable(\App\Enums\PaymentGateway::PayPal))<span class="status s-done ms-1"><i class="fa-solid fa-circle-check"></i>Taking payments</span>@endif
    </h3>
    <p>Customers approve the payment on PayPal and come back here; the money is captured straight away.</p>
    <div class="row g-3">
      <div class="col-12">@include('admin.settings.partials.switch', ['name' => 'paypal_enabled', 'label' => 'Accept PayPal', 'checked' => $values['paypal_enabled']])</div>
      <div class="col-md-6">
        <label class="form-label" for="f_paypal_mode">Mode</label>
        <select class="form-select @error('paypal_mode') is-invalid @enderror" id="f_paypal_mode" name="paypal_mode" data-show-source>
          @foreach ($modes as $mode)
            <option value="{{ $mode->value }}" @selected(old('paypal_mode', $values['paypal_mode']) === $mode->value)>{{ $mode->label() }}</option>
          @endforeach
        </select>
        <div class="form-text">Sandbox uses PayPal's test accounts (developer.paypal.com).</div>
      </div>
    </div>

    @foreach ($modes as $mode)
      @php $m = $mode->value; @endphp
      <div class="row g-3 mt-0" data-show-when="paypal_mode={{ $m }}">
        @include('admin.settings.partials.field', ['name' => "paypal_{$m}_client_id", 'label' => 'Client ID', 'value' => $values["paypal_{$m}_client_id"], 'hint' => 'PayPal Developer → Apps & Credentials → your app.', 'attrs' => ['maxlength' => 255, 'spellcheck' => 'false', 'autocomplete' => 'off']])
        @include('admin.settings.partials.secret', ['name' => "paypal_{$m}_client_secret", 'label' => 'Secret', 'saved' => $saved_secrets["paypal_{$m}_client_secret"]])
        @include('admin.settings.partials.field', ['name' => "paypal_{$m}_webhook_id", 'label' => 'Webhook ID', 'value' => $values["paypal_{$m}_webhook_id"], 'hint' => 'Shown after you add the webhook below to your PayPal app.', 'attrs' => ['maxlength' => 64, 'spellcheck' => 'false', 'autocomplete' => 'off']])
      </div>
    @endforeach

    <div class="row g-3 mt-0">
      <div class="col-12">
        <label class="form-label" for="paypalWebhook">Webhook URL</label>
        <input type="text" class="form-control" id="paypalWebhook" value="{{ $webhooks['paypal'] }}" readonly onfocus="this.select()">
        <div class="form-text">Subscribe to <code>PAYMENT.CAPTURE.COMPLETED</code>, <code>PAYMENT.CAPTURE.DENIED</code>, <code>PAYMENT.CAPTURE.DECLINED</code> and <code>PAYMENT.CAPTURE.REFUNDED</code>.</div>
      </div>
    </div>
  </div>

  {{-- Bank transfer --}}
  <div class="ad-form-section">
    <h3><i class="fa-solid fa-building-columns me-1"></i> Bank transfer
      @if ($isAvailable(\App\Enums\PaymentGateway::BankTransfer))<span class="status s-done ms-1"><i class="fa-solid fa-circle-check"></i>Taking payments</span>@endif
    </h3>
    <p>Customers see these details and a reference to quote. Confirm each transfer under Finance → Payments.</p>
    <div class="row g-3">
      <div class="col-12">@include('admin.settings.partials.switch', ['name' => 'bank_enabled', 'label' => 'Accept bank transfers', 'checked' => $values['bank_enabled']])</div>
      @include('admin.settings.partials.field', ['name' => 'bank_account_name', 'label' => 'Account name', 'value' => $values['bank_account_name'], 'attrs' => ['maxlength' => 120]])
      @include('admin.settings.partials.field', ['name' => 'bank_name', 'label' => 'Bank name', 'value' => $values['bank_name'], 'attrs' => ['maxlength' => 120]])
      @include('admin.settings.partials.field', ['name' => 'bank_account_number', 'label' => 'Account number', 'value' => $values['bank_account_number'], 'attrs' => ['maxlength' => 40, 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'bank_routing_number', 'label' => 'Routing number (ABA)', 'value' => $values['bank_routing_number'], 'optional' => true, 'attrs' => ['maxlength' => 20, 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'bank_swift', 'label' => 'SWIFT / BIC', 'value' => $values['bank_swift'], 'optional' => true, 'hint' => 'For international transfers.', 'attrs' => ['maxlength' => 11, 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'bank_iban', 'label' => 'IBAN', 'value' => $values['bank_iban'], 'optional' => true, 'attrs' => ['maxlength' => 42, 'autocomplete' => 'off']])
      @include('admin.settings.partials.field', ['name' => 'bank_payment_days', 'label' => 'Pay within', 'type' => 'number', 'value' => $values['bank_payment_days'], 'suffix' => 'days', 'attrs' => ['min' => 1, 'max' => 60, 'step' => 1]])
      @include('admin.settings.partials.field', ['name' => 'bank_instructions', 'label' => 'Extra instructions', 'value' => $values['bank_instructions'], 'optional' => true, 'col' => 'col-12', 'maxCount' => 500, 'attrs' => ['maxlength' => 500, 'placeholder' => 'e.g. We start work as soon as the transfer arrives (1–2 business days).']])
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save payment settings</button>
  </div>
</form>
@endsection
