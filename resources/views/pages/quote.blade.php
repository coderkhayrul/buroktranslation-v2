@extends('layouts.frontend')

@section('title', 'Your quote '.$quote->reference.' | Burok Translation')
@section('meta_description', 'Review and accept your translation quote.')
@section('body_class', 'page-order')

@php
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $order = $quote->order;
    $paid = $order?->isPaid();
    $open = $quote->isOpen() || ($order !== null && ! $paid && $order->status === \App\Enums\OrderStatus::PendingPayment);
    $payOptions = [
        'stripe' => ['payCard', 'fa-regular fa-credit-card', 'Card'],
        'paypal' => ['payPaypal', 'fa-brands fa-paypal', 'PayPal'],
        'bank_transfer' => ['payBank', 'fa-solid fa-building-columns', 'Bank transfer'],
    ];
    $bank = session('bank');
@endphp

@push('styles')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<section class="page-hero page-hero-order">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row align-items-end g-4">
      <div class="col-lg-7">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Your quote</li>
          </ol>
        </nav>
        <h1 class="page-title">Your quote {{ $quote->reference }}</h1>
        <p class="page-lead">Hi {{ $quote->customer_name }}, here is the price for your translation. Accept it and pay, and a certified linguist starts on your documents.</p>
      </div>
    </div>
  </div>
</section>

<section class="order-section">
  <div class="container">
    <div class="row g-4 g-xl-5">
      <div class="col-lg-8">
        <div class="order-card">
          @if ($bank)
            <div class="step-head">
              <h2>Order {{ $order?->number }} is saved</h2>
              <p>Send the bank transfer below. Work starts when it arrives, usually in 1 to 2 business days.</p>
            </div>
            <div class="info-note">
              <i class="fa-solid fa-building-columns"></i>
              <p>
                Amount: <strong>{{ $bank['amount'] ?? $money($quote->total_cents) }}</strong><br>
                Reference: <strong>{{ $bank['reference'] ?? $order?->number }}</strong>
                @foreach (['account_name' => 'Account name', 'bank_name' => 'Bank', 'account_number' => 'Account number', 'routing_number' => 'Routing number', 'iban' => 'IBAN', 'swift' => 'SWIFT / BIC'] as $key => $label)
                  @if (! empty($bank[$key]))<br>{{ $label }}: {{ $bank[$key] }}@endif
                @endforeach
                @if (! empty($bank['notes']))<br>{{ $bank['notes'] }}@endif
              </p>
            </div>
            <div class="wizard-nav">
              <a href="{{ route('track', ['order' => $order?->number]) }}" class="btn btn-brand"><i class="fa-solid fa-magnifying-glass"></i>Track your order</a>
            </div>
          @elseif ($paid)
            <div class="step-head">
              <h2>Thank you, this quote is paid</h2>
              <p>Your order number is <strong>{{ $order->number }}</strong>. We email you at each stage.</p>
            </div>
            <div class="wizard-nav">
              <a href="{{ route('track', ['order' => $order->number]) }}" class="btn btn-brand"><i class="fa-solid fa-magnifying-glass"></i>Track your order</a>
            </div>
          @elseif (! $open)
            <div class="step-head">
              <h2>{{ $quote->isExpired() ? 'This quote has expired' : 'This quote is no longer available' }}</h2>
              <p>Please contact us and we will send you a new price.</p>
            </div>
            <div class="wizard-nav">
              <a href="{{ url('/contact') }}" class="btn btn-brand">Contact us</a>
            </div>
          @else
            <form method="POST" action="{{ $formAction ?? route('quotes.accept', $token) }}" novalidate>
              @csrf
              <div class="step-head">
                <h2>{{ $order ? 'Complete your payment' : 'Accept and pay' }}</h2>
                <p>{{ $order ? 'Your order '.$order->number.' is saved. Choose how to pay.' : 'Valid until '.$quote->valid_until->format('F j, Y').'.' }}</p>
              </div>

              @if ($quote->message)
                <div class="info-note">
                  <i class="fa-solid fa-comment"></i>
                  <p style="white-space: pre-line;">{{ $quote->message }}</p>
                </div>
              @endif

              @if ($quote->shipping_method && ! $order)
                <h3 class="sub-head">Shipping address for the printed copy</h3>
                <div class="row g-3">
                  <div class="col-12">
                    <label class="form-label" for="shipAddress">Street address</label>
                    <input type="text" class="form-control @error('address_line') is-invalid @enderror" id="shipAddress" name="address_line" value="{{ old('address_line') }}" autocomplete="street-address" maxlength="255" required>
                    @error('address_line')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-5">
                    <label class="form-label" for="shipCity">City</label>
                    <input type="text" class="form-control @error('city') is-invalid @enderror" id="shipCity" name="city" value="{{ old('city') }}" autocomplete="address-level2" maxlength="120" required>
                    @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-3 col-6">
                    <label class="form-label" for="shipZip">Postal code</label>
                    <input type="text" class="form-control @error('postal_code') is-invalid @enderror" id="shipZip" name="postal_code" value="{{ old('postal_code') }}" autocomplete="postal-code" maxlength="20" required>
                    @error('postal_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                  <div class="col-md-4 col-6">
                    <label class="form-label" for="shipCountry">Country</label>
                    <input type="text" class="form-control @error('country') is-invalid @enderror" id="shipCountry" name="country" value="{{ old('country', 'United States') }}" autocomplete="country-name" maxlength="80" required>
                    @error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>
                </div>
              @endif

              <h3 class="sub-head">Payment method</h3>
              @if ($gateways === [])
                <p class="pay-note"><i class="fa-solid fa-circle-info"></i>Online payment is not available right now. Please contact us to pay.</p>
              @else
                <div class="pay-grid" role="radiogroup" aria-label="Payment method">
                  @foreach ($gateways as $gateway)
                    @php [$payId, $payIcon, $payLabel] = $payOptions[$gateway->value]; @endphp
                    <input type="radio" class="btn-check" name="payment" id="{{ $payId }}" value="{{ $gateway->value }}" @checked(old('payment', $gateways[0]->value) === $gateway->value)>
                    <label class="pay-option" for="{{ $payId }}"><i class="{{ $payIcon }}"></i><span>{{ $payLabel }}</span></label>
                  @endforeach
                </div>
                @error('payment')<div class="upload-error d-block" role="alert">{{ $message }}</div>@enderror
                <p class="pay-note"><i class="fa-solid fa-lock"></i>Card and PayPal payments are finished on the secure payment page.</p>
              @endif

              <div class="form-check terms-check">
                <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" id="terms" name="terms" value="1" required>
                <label class="form-check-label" for="terms">I agree to the <a href="{{ url('/terms') }}">terms of service</a> and <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</label>
                @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
              </div>

              @error('quote')<div class="upload-error d-block" role="alert">{{ $message }}</div>@enderror

              <div class="wizard-nav">
                <span></span>
                <button type="submit" class="btn btn-brand" @disabled($gateways === [])><i class="fa-solid fa-lock"></i>{{ $order ? 'Pay ' : 'Accept and pay ' }}{{ $money($quote->total_cents) }}</button>
              </div>
            </form>
          @endif
        </div>
      </div>

      <div class="col-lg-4">
        <aside class="summary" aria-label="Quote summary">
          <div class="summary-card">
            <h3>Quote summary</h3>
            <dl class="summary-list">
              <div><dt>Service</dt><dd>{{ $quote->service_type->label() }}</dd></div>
              <div><dt>Languages</dt><dd>{{ $quote->source?->name_en }} to {{ $quote->target?->name_en }}</dd></div>
              <div><dt>{{ $quote->service_type === \App\Enums\ServiceType::Certified ? 'Pages' : 'Words' }}</dt><dd>{{ number_format($quote->quantity) }}</dd></div>
              <div><dt>Delivery</dt><dd>About {{ $quote->turnaround_hours }} hours</dd></div>
            </dl>
            <ul class="summary-lines list-unstyled">
              @foreach ($quote->lines as $line)
                <li><span>{{ $line['label'] }}</span><span>{{ $money((int) $line['amount_cents']) }}</span></li>
              @endforeach
            </ul>
            <div class="summary-total">
              <span>Total</span>
              <strong>{{ $money($quote->total_cents) }}</strong>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</section>
@endsection
