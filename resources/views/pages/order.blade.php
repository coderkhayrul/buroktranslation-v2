@extends('layouts.frontend')

@section('title', 'Order a Translation | Burok Translation')
@section('meta_description', 'Order a certified or standard translation in four short steps. Upload your documents, choose delivery and pay securely.')
@section('body_class', 'page-order')

@php
    $cents = fn ($amount): int => \App\Services\Pricing\Money::toCents((string) $amount);
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    // "$22" for whole dollars, "$0.08" for word rates (as on the design)
    $price = fn ($amount): string => '$'.rtrim(rtrim(number_format((float) $amount, 4, '.', ''), '0'), '.');
    $maxMb = intdiv((int) config('documents.max_upload_kb'), 1024);
    $customer = auth('web')->user();
    $payOptions = [
        'stripe' => ['payCard', 'fa-regular fa-credit-card', 'Card', 'card'],
        'paypal' => ['payPaypal', 'fa-brands fa-paypal', 'PayPal', 'paypal'],
        'bank_transfer' => ['payBank', 'fa-solid fa-building-columns', 'Bank transfer', 'bank'],
    ];
@endphp

@section('content')

<!-- =========================================================
     PAGE HEADER
========================================================== -->
<section class="page-hero page-hero-order">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row align-items-end g-4">
      <div class="col-lg-7">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Order</li>
          </ol>
        </nav>
        <h1 class="page-title">Start your order</h1>
        <p class="page-lead">Four short steps. Upload your documents, choose delivery, and a certified linguist starts within the hour.</p>
      </div>
      <div class="col-lg-5">
        <ul class="page-hero-points list-unstyled">
          <li><i class="fa-solid fa-shield-halved"></i>Acceptance guarantee</li>
          <li><i class="fa-solid fa-lock"></i>Encrypted uploads</li>
          <li><i class="fa-solid fa-rotate"></i>Free revisions</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ORDER WIZARD + SUMMARY
========================================================== -->
<section class="order-section" id="order-form">
  <div class="container">
    <div class="row g-4 g-xl-5">

      <!-- Wizard -->
      <div class="col-lg-8">
        <form class="order-card" id="orderForm" method="POST" action="{{ route('order.store') }}" enctype="multipart/form-data" novalidate data-quote-url="{{ route('quote.calculate') }}" data-analyze-url="{{ route('documents.analyze') }}">
          @csrf

          <!-- Stepper -->
          <div class="stepper" id="stepper">
            <ol class="stepper-list list-unstyled">
              <li class="stepper-item active" data-step="1"><span class="stepper-dot">1</span><span class="stepper-label">Service</span></li>
              <li class="stepper-item" data-step="2"><span class="stepper-dot">2</span><span class="stepper-label">Documents</span></li>
              <li class="stepper-item" data-step="3"><span class="stepper-dot">3</span><span class="stepper-label">Delivery</span></li>
              <li class="stepper-item" data-step="4"><span class="stepper-dot">4</span><span class="stepper-label">Details &amp; pay</span></li>
            </ol>
            <div class="stepper-mobile">
              <span id="stepCount">Step 1 of 4</span>
              <strong id="stepName">Service</strong>
            </div>
            <div class="stepper-bar" aria-hidden="true"><span id="stepBar"></span></div>
          </div>

          <!-- STEP 1: Service ------------------------------------------>
          <div class="order-step active" data-step="1">
            <div class="step-head">
              <h2>What do you need translated?</h2>
              <p>Choose the service and the language pair.</p>
            </div>

            <div class="row g-3 choice-grid" role="radiogroup" aria-label="Service">
              <div class="col-md-6">
                <input type="radio" class="btn-check" name="service" id="svcCertified" value="certified" checked>
                <label class="choice-card" for="svcCertified">
                  <span class="choice-top">
                    <span class="choice-icon"><i class="fa-solid fa-stamp"></i></span>
                    <span class="choice-check"><i class="fa-solid fa-check"></i></span>
                  </span>
                  <strong>Certified translation</strong>
                  <span class="choice-desc">Signed and stamped. For USCIS, courts, universities and embassies.</span>
                  <span class="choice-price">{{ $price($rates['certified_page_rate']) }} <small>per page</small></span>
                </label>
              </div>
              <div class="col-md-6">
                <input type="radio" class="btn-check" name="service" id="svcStandard" value="standard">
                <label class="choice-card" for="svcStandard">
                  <span class="choice-top">
                    <span class="choice-icon"><i class="fa-solid fa-file-pen"></i></span>
                    <span class="choice-check"><i class="fa-solid fa-check"></i></span>
                  </span>
                  <strong>Standard translation</strong>
                  <span class="choice-desc">Editable Word file for reading, business or publishing.</span>
                  <span class="choice-price">{{ $price($rates['standard_word_rate']) }} <small>per word</small></span>
                </label>
              </div>
            </div>

            <div class="lang-pair">
              <div class="lang-field">
                <label class="form-label" for="langFrom">Translate from</label>
                <select class="form-select" id="langFrom" name="source_language_id" required>
                  <option value="">Choose a language</option>@foreach ($languages as $language)<option value="{{ $language->id }}">{{ $language->name_en }}</option>@endforeach
                </select>
                <div class="invalid-feedback">Choose the language your document is in.</div>
              </div>
              <button type="button" class="swap-btn" id="swapLang" aria-label="Swap languages"><i class="fa-solid fa-arrow-right-arrow-left"></i></button>
              <div class="lang-field">
                <label class="form-label" for="langTo">Translate to</label>
                <select class="form-select" id="langTo" name="target_language_id" required>
                  <option value="">Choose a language</option>@foreach ($languages as $language)<option value="{{ $language->id }}" @selected($language->code === 'en')>{{ $language->name_en }}</option>@endforeach
                </select>
                <div class="invalid-feedback" id="langToError">Choose the language you need.</div>
              </div>
            </div>

            <div class="mt-4">
              <label class="form-label" for="purpose">What is the translation for?</label>
              <select class="form-select" id="purpose" name="purpose">
                @foreach (\App\Enums\OrderPurpose::cases() as $purpose)
                <option value="{{ $purpose->value }}">{{ $purpose->label() }}</option>
                @endforeach
              </select>
              <div class="form-text">We use this to format your translation the way that office expects.</div>
            </div>
          </div>

          <!-- STEP 2: Documents ---------------------------------------->
          <div class="order-step" data-step="2">
            <div class="step-head">
              <h2>Upload your documents</h2>
              <p>Clear phone photos are fine. PDF, JPG, PNG or Word, up to {{ $maxMb }} MB each.</p>
            </div>

            <label class="dropzone" id="dropzone" for="fileInput">
              <input type="file" id="fileInput" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="visually-hidden">
              <span class="dz-icon"><i class="fa-solid fa-cloud-arrow-up"></i></span>
              <strong class="dz-title d-none d-md-block">Drag files here or <u>browse</u></strong>
              <strong class="dz-title d-md-none">Tap to add files or take a photo</strong>
              <span class="dz-note">Up to 10 files. Files are encrypted as they upload.</span>
            </label>
            <div class="upload-error" id="uploadError" role="alert"></div>

            <div class="file-list-head" id="fileListHead">
              <span>Your files</span>
              <span class="pages-col">Pages</span>
            </div>
            <ul class="file-list list-unstyled" id="fileList"></ul>

            <div class="word-count" id="wordCountBox">
              <label class="form-label" for="wordCount">Approximate word count</label>
              <div class="qty">
                <button type="button" class="qty-btn" data-target="#wordCount" data-step="-100" aria-label="Fewer words"><i class="fa-solid fa-minus"></i></button>
                <input type="number" class="form-control" id="wordCount" name="words" value="500" min="1" step="100">
                <button type="button" class="qty-btn" data-target="#wordCount" data-step="100" aria-label="More words"><i class="fa-solid fa-plus"></i></button>
              </div>
              <div class="form-text">Not sure? Give your best guess. We count the words after upload and refund any difference.</div>
            </div>

            <div class="info-note">
              <i class="fa-solid fa-circle-info"></i>
              <p>One page is one side of a document with up to 250 words. A two-sided certificate counts as two pages only if the back needs translating.</p>
            </div>
          </div>

          <!-- STEP 3: Delivery ----------------------------------------->
          <div class="order-step" data-step="3">
            <div class="step-head">
              <h2>When do you need it?</h2>
              <p>Delivery times start when you place the order.</p>
            </div>

            <div class="row g-3 choice-grid" role="radiogroup" aria-label="Turnaround">
              <div class="col-md-6">
                <input type="radio" class="btn-check" name="speed" id="speedStandard" value="standard" checked>
                <label class="choice-card choice-card-sm" for="speedStandard">
                  <span class="choice-top">
                    <span class="choice-icon"><i class="fa-regular fa-clock"></i></span>
                    <span class="choice-check"><i class="fa-solid fa-check"></i></span>
                  </span>
                  <strong>Standard</strong>
                  <span class="choice-desc" id="etaStandard">Ready in about 24 hours</span>
                  <span class="choice-price">Included</span>
                </label>
              </div>
              <div class="col-md-6">
                <input type="radio" class="btn-check" name="speed" id="speedRush" value="rush">
                <label class="choice-card choice-card-sm" for="speedRush">
                  <span class="choice-top">
                    <span class="choice-icon"><i class="fa-solid fa-bolt"></i></span>
                    <span class="choice-check"><i class="fa-solid fa-check"></i></span>
                  </span>
                  <strong>Rush</strong>
                  <span class="choice-desc" id="etaRush">Ready in about 12 hours</span>
                  <span class="choice-price">+{{ (int) $rates['rush_surcharge_percent'] }}%</span>
                </label>
              </div>
            </div>

            <h3 class="sub-head">Add-ons <small>optional</small></h3>
            <div class="addon-list">
              <label class="addon-row" for="addNotary">
                <input class="form-check-input" type="checkbox" id="addNotary" name="notarization" value="1" data-price="{{ $cents($rates['notarization_fee']) }}" data-name="Notarization">
                <span class="addon-icon"><i class="fa-solid fa-certificate"></i></span>
                <span class="addon-text"><strong>Notarization</strong><small>A notary verifies the translator's signature. Often asked for by courts.</small></span>
                <span class="addon-price">{{ $money($cents($rates['notarization_fee'])) }}</span>
              </label>
              <label class="addon-row" for="addApostille">
                <input class="form-check-input" type="checkbox" id="addApostille" name="apostille" value="1" data-price="{{ $cents($rates['apostille_fee']) }}" data-name="Apostille">
                <span class="addon-icon"><i class="fa-solid fa-globe"></i></span>
                <span class="addon-text"><strong>Apostille</strong><small>For documents used in another country. Includes notarization.</small></span>
                <span class="addon-price">{{ $money($cents($rates['apostille_fee'])) }}</span>
              </label>
              <label class="addon-row" for="addHardCopy">
                <input class="form-check-input" type="checkbox" id="addHardCopy" name="printed_copy" value="1" data-price="0" data-name="Printed copy">
                <span class="addon-icon"><i class="fa-solid fa-envelope-open-text"></i></span>
                <span class="addon-text"><strong>Printed copy by mail</strong><small>A signed paper copy, shipped the day it's ready.</small></span>
                <span class="addon-price">from {{ $money(min($shipping)) }}</span>
              </label>
            </div>

            <!-- shipping, shown when a printed copy is chosen -->
            <div class="shipping-box" id="shippingBox">
              <h3 class="sub-head mt-0">Shipping</h3>
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label" for="shipSpeed">Shipping method</label>
                  <select class="form-select" id="shipSpeed" name="shipping_method">
                    @foreach (\App\Enums\ShippingMethod::cases() as $method)
                    <option value="{{ $method->value }}" data-price="{{ $shipping[$method->value] }}">{{ $method->optionLabel() }} ({{ $money($shipping[$method->value]) }})</option>
                    @endforeach
                  </select>
                </div>
                <div class="col-12">
                  <label class="form-label" for="shipAddress">Street address</label>
                  <input type="text" class="form-control" id="shipAddress" name="ship_address" value="{{ $customer?->ship_address_line }}" autocomplete="street-address" data-ship-required>
                  <div class="invalid-feedback">Enter the street address.</div>
                </div>
                <div class="col-md-5">
                  <label class="form-label" for="shipCity">City</label>
                  <input type="text" class="form-control" id="shipCity" name="ship_city" value="{{ $customer?->ship_city }}" autocomplete="address-level2" data-ship-required>
                  <div class="invalid-feedback">Enter the city.</div>
                </div>
                <div class="col-md-3 col-6">
                  <label class="form-label" for="shipZip">Postal code</label>
                  <input type="text" class="form-control" id="shipZip" name="ship_zip" value="{{ $customer?->ship_postal_code }}" autocomplete="postal-code" data-ship-required>
                  <div class="invalid-feedback">Enter the postal code.</div>
                </div>
                <div class="col-md-4 col-6">
                  <label class="form-label" for="shipCountry">Country</label>
                  <input type="text" class="form-control" id="shipCountry" name="ship_country" value="{{ $customer?->ship_country ?: 'United States' }}" autocomplete="country-name" data-ship-required>
                  <div class="invalid-feedback">Enter the country.</div>
                </div>
              </div>
            </div>
          </div>

          <!-- STEP 4: Details & payment -------------------------------->
          <div class="order-step" data-step="4">
            <div class="step-head">
              <h2>Your details</h2>
              <p>We send the finished translation and updates to this email.</p>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label" for="fullName">Full name</label>
                <input type="text" class="form-control" id="fullName" name="full_name" value="{{ $customer?->name }}" autocomplete="name" maxlength="150" required>
                <div class="invalid-feedback">Enter your full name.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="email">Email</label>
                <input type="email" class="form-control" id="email" name="email" value="{{ $customer?->email }}" autocomplete="email" inputmode="email" maxlength="190" required>
                <div class="invalid-feedback">Enter a valid email, like name@example.com.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label" for="phone">Phone <span class="optional">optional</span></label>
                <input type="tel" class="form-control" id="phone" name="phone" autocomplete="tel" inputmode="tel" maxlength="30">
              </div>
              <div class="col-md-6">
                <label class="form-label" for="nameSpelling">Names as they should appear <span class="optional">optional</span></label>
                <input type="text" class="form-control" id="nameSpelling" name="name_spelling" maxlength="150" placeholder="e.g. María Elena Torres">
              </div>
              <div class="col-12">
                <label class="form-label" for="notes">Notes for your translator <span class="optional">optional</span></label>
                <textarea class="form-control" id="notes" name="notes" rows="3" maxlength="2000" placeholder="Anything we should know, such as spellings, dates or the office you're submitting to."></textarea>
              </div>
            </div>

            <h3 class="sub-head">Payment method</h3>
            <div class="pay-grid" role="radiogroup" aria-label="Payment method">
              @foreach ($gateways as $gateway)
              @php [$payId, $payIcon, $payLabel, $payKind] = $payOptions[$gateway->value]; @endphp
              <input type="radio" class="btn-check" name="payment" id="{{ $payId }}" value="{{ $gateway->value }}" data-kind="{{ $payKind }}" @checked($loop->first)>
              <label class="pay-option" for="{{ $payId }}"><i class="{{ $payIcon }}"></i><span>{{ $payLabel }}</span></label>
              @endforeach
              @if ($onAccountDays)
              <input type="radio" class="btn-check" name="payment" id="payInvoice" value="{{ \App\Http\Requests\Orders\PlaceOrderRequest::ON_ACCOUNT }}" data-kind="invoice" @checked($gateways === [])>
              <label class="pay-option" for="payInvoice"><i class="fa-solid fa-file-invoice"></i><span>Monthly invoice</span></label>
              @endif
            </div>
            @if ($gateways === [] && ! $onAccountDays)
            <p class="pay-note" id="payNote"><i class="fa-solid fa-circle-info"></i>Online payment is not available right now. Please call us at {{ $supportPhone }} to place your order.</p>
            @else
            <p class="pay-note" id="payNote"><i class="fa-solid fa-lock"></i>You'll enter card details on our secure payment page after you place the order.</p>
            @endif

            <div class="form-check terms-check">
              <input class="form-check-input" type="checkbox" id="terms" name="terms" value="1" required>
              <label class="form-check-label" for="terms">I agree to the <a href="{{ url('/terms') }}">terms of service</a> and <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</label>
              <div class="invalid-feedback">Please accept the terms to place your order.</div>
            </div>
          </div>

          <div class="upload-error" id="orderError" role="alert"></div>

          <!-- Wizard navigation -->
          <div class="wizard-nav">
            <button type="button" class="btn btn-outline-ink" id="prevBtn"><i class="fa-solid fa-arrow-left"></i>Back</button>
            <button type="button" class="btn btn-brand" id="nextBtn">Continue<i class="fa-solid fa-arrow-right"></i></button>
            <button type="submit" class="btn btn-brand" id="submitBtn"><i class="fa-solid fa-lock"></i>Place order</button>
          </div>
        </form>
      </div>

      <!-- Summary -->
      <div class="col-lg-4">
        <aside class="summary" id="orderSummary" aria-label="Order summary">
          <div class="summary-card">
            <h3>Order summary</h3>
            <dl class="summary-list">
              <div><dt>Service</dt><dd id="sumService">Certified translation</dd></div>
              <div><dt>Languages</dt><dd id="sumLang">Choose languages</dd></div>
              <div><dt id="sumQtyLabel">Pages</dt><dd id="sumQty">1</dd></div>
              <div><dt>Delivery</dt><dd id="sumSpeed">Standard</dd></div>
            </dl>

            <ul class="summary-lines list-unstyled" id="sumLines"></ul>

            <div class="promo">
              <input type="text" class="form-control" id="promoCode" placeholder="Promo code" aria-label="Promo code">
              <button type="button" class="btn btn-outline-ink" id="promoBtn">Apply</button>
            </div>
            <small class="promo-msg" id="promoMsg" role="status"></small>

            <div class="summary-total">
              <span>Total</span>
              <strong id="sumTotal">{{ $money($cents($rates['certified_page_rate'])) }}</strong>
            </div>

            <div class="eta">
              <i class="fa-regular fa-calendar-check"></i>
              <div><small>Estimated delivery</small><strong id="sumEta">Tomorrow</strong></div>
            </div>
          </div>

          <div class="guarantee-card">
            <i class="fa-solid fa-shield-halved"></i>
            <div>
              <strong>Acceptance guarantee</strong>
              <p>If an office rejects your certified translation, we fix it free or refund you in full.</p>
            </div>
          </div>

          <div class="help-card">
            <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop" alt="Support agent">
            <div>
              <strong>Questions about your order?</strong>
              <a href="tel:{{ preg_replace('/[^\d+]/', '', $supportPhone) }}">{{ $supportPhone }}</a>
            </div>
          </div>
        </aside>
      </div>

    </div>
  </div>
</section>

<!-- =========================================================
     AFTER YOU ORDER
========================================================== -->
<section class="section after-order bg-mint">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-start">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>What happens after you order</h2>
          <p>You'll get an email at each stage, and you can check progress in your account at any time.</p>
        </div>
      </div>
      <div class="col-lg-7">
        <ol class="timeline list-unstyled">
          <li>
            <span class="tl-dot">1</span>
            <div><h4>We confirm within minutes</h4><p>You get a receipt and a delivery time. If anything in a scan is unclear, we ask before we start.</p></div>
          </li>
          <li>
            <span class="tl-dot">2</span>
            <div><h4>A certified linguist translates</h4><p>A native speaker translates, then a second linguist checks every name, date and number.</p></div>
          </li>
          <li>
            <span class="tl-dot">3</span>
            <div><h4>You download, review and submit</h4><p>Your signed PDF arrives by email. Ask for changes any time, free of charge.</p></div>
          </li>
        </ol>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ORDER FAQ
========================================================== -->
<section class="section faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <div class="section-head text-start">
          <h2>Ordering questions</h2>
          <p>More answers on the <a href="{{ url('/faq') }}">full FAQ</a>.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="orderFaq">
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#of1" aria-expanded="true">What if my files are blurry or incomplete?</button></h3>
            <div id="of1" class="accordion-collapse collapse show" data-bs-parent="#orderFaq"><div class="accordion-body">We check every file before we start. If something can't be read, we email you and pause the clock until you send a clearer copy.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#of2" aria-expanded="false">Can I change my order after placing it?</button></h3>
            <div id="of2" class="accordion-collapse collapse" data-bs-parent="#orderFaq"><div class="accordion-body">Yes. Reply to your confirmation email within the first hour to add files, change languages or add notarization.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#of3" aria-expanded="false">What if the page count is different from my estimate?</button></h3>
            <div id="of3" class="accordion-collapse collapse" data-bs-parent="#orderFaq"><div class="accordion-body">We confirm the count before we start. If it's lower, we refund the difference. If it's higher, we ask you before charging anything extra.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#of4" aria-expanded="false">Do you offer refunds?</button></h3>
            <div id="of4" class="accordion-collapse collapse" data-bs-parent="#orderFaq"><div class="accordion-body">Yes. You get a full refund if we miss your delivery time, or if an office rejects a certified translation and we can't fix it.</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

@endsection

@push('modals')

<!-- Mobile checkout bar (phones): total + next step -->
<div class="checkout-bar d-lg-none" id="checkoutBar">
  <a href="#orderSummary" class="cb-total">
    <small>Total <i class="fa-solid fa-chevron-up"></i></small>
    <strong id="barTotal">{{ $money($cents($rates['certified_page_rate'])) }}</strong>
  </a>
  <button type="button" class="btn btn-brand" id="barNext">Continue<i class="fa-solid fa-arrow-right"></i></button>
</div>

<!-- Order placed -->
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content success-modal">
      <div class="success-icon"><svg viewBox="0 0 52 52" width="72" height="72"><circle cx="26" cy="26" r="24" fill="#1C995E"/><path class="success-check" d="M15 27l7 7 15-16" fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
      <h2 id="successTitle">Order placed</h2>
      <p>Your order number is <strong id="orderNumber">BT-000000</strong>. We sent the receipt to <strong id="orderEmail">you</strong>.</p>
      <div class="success-eta"><i class="fa-regular fa-calendar-check"></i><span>Estimated delivery <strong id="orderEta"></strong></span></div>
      <div class="info-note text-start d-none" id="bankBox"><i class="fa-solid fa-building-columns"></i><p id="bankDetails"></p></div>
      <div class="success-actions">
        <a href="{{ route('track') }}" class="btn btn-brand" id="trackLink">Track your order</a>
        <a href="{{ route('home') }}" class="btn btn-outline-ink">Back to home</a>
      </div>
    </div>
  </div>
</div>


<!-- =========================================================
     FOOTER — reuse on every page
@endpush

@push('scripts')
<script>window.BUROK_ORDER = {!! json_encode(['minPagesNote' => true, 'rushPercent' => (int) $rates['rush_surcharge_percent'], 'maxFiles' => \App\Http\Requests\Orders\PlaceOrderRequest::MAX_FILES, 'maxBytes' => (int) config('documents.max_upload_kb') * 1024, 'netDays' => $onAccountDays], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
<script src="{{ asset('frontend/js/order.js') }}"></script>
@endpush
