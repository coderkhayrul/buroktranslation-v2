@extends('layouts.frontend')

@section('body_class', 'page-pricing')

@section('content')
<!-- =========================================================
     PAGE HEADER
========================================================== -->
<section class="page-hero page-hero-plain">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Pricing</li>
          </ol>
        </nav>
        <h1 class="page-title">One flat price. No surprises at checkout.</h1>
        <p class="page-lead mx-auto">You see the full price before you upload anything. No hidden fees, no minimum on certified orders, and free revisions on every translation.</p>
        <ul class="page-hero-points list-unstyled justify-content-center">
          <li><i class="fa-solid fa-tag"></i>No hidden fees</li>
          <li><i class="fa-solid fa-rotate"></i>Free revisions</li>
          <li><i class="fa-solid fa-clock-rotate-left"></i>Refund if we're late</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     PLANS
========================================================== -->
<section class="plans-section">
  <div class="container">
    <div class="row g-4 justify-content-center">

      <div class="col-md-6 col-lg-4">
        <div class="plan-card">
          <div class="plan-icon"><i class="fa-solid fa-file-pen"></i></div>
          <h2>Standard</h2>
          <p class="plan-desc">For reading, publishing and everyday business documents.</p>
          <div class="plan-price"><span class="amount">{{ $prices['standard'] }}</span><span class="unit">per word</span></div>
          <p class="plan-note">{{ $prices['minimum'] }} minimum order</p>
          <a href="{{ route('order') }}?service=standard" class="btn btn-outline-ink w-100">Order standard</a>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>Native-speaking professional translator</li>
            <li><i class="fa-solid fa-check"></i>Editable Word file in your layout</li>
            <li><i class="fa-solid fa-check"></i>Delivered in 24 hours for up to 1,500 words</li>
            <li><i class="fa-solid fa-check"></i>Unlimited free revisions</li>
          </ul>
        </div>
      </div>

      <div class="col-md-6 col-lg-4 order-first order-md-0">
        <div class="plan-card plan-featured">
          <span class="plan-badge">Most requested</span>
          <div class="plan-icon"><i class="fa-solid fa-stamp"></i></div>
          <h2>Certified</h2>
          <p class="plan-desc">For USCIS, courts, universities, embassies and banks.</p>
          <div class="plan-price"><span class="amount">{{ $prices['certified'] }}</span><span class="unit">per page</span></div>
          <p class="plan-note">Up to 250 words per page</p>
          <a href="{{ route('order') }}?service=certified" class="btn btn-brand w-100">Order certified</a>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>Signed certificate of accuracy</li>
            <li><i class="fa-solid fa-check"></i>USCIS acceptance guaranteed</li>
            <li><i class="fa-solid fa-check"></i>Delivered in 24 hours for up to 3 pages</li>
            <li><i class="fa-solid fa-check"></i>Second-linguist review of names and dates</li>
            <li><i class="fa-solid fa-check"></i>Unlimited free revisions</li>
          </ul>
        </div>
      </div>

      @feature('business_accounts') {{-- switched off: config/features.php --}}
      <div class="col-md-6 col-lg-4">
        <div class="plan-card plan-dark">
          <div class="plan-icon"><i class="fa-solid fa-building"></i></div>
          <h2>Business</h2>
          <p class="plan-desc">For law firms, universities and teams that translate every month.</p>
          <div class="plan-price"><span class="plan-from">from</span><span class="amount">$17</span><span class="unit">per page</span></div>
          <p class="plan-note">Volume pricing from 50 pages a month</p>
          <a href="{{ url('/contact') }}?topic=business" class="btn btn-white w-100">Talk to sales</a>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>One monthly invoice, net-30 terms</li>
            <li><i class="fa-solid fa-check"></i>Unlimited team members</li>
            <li><i class="fa-solid fa-check"></i>Dedicated project manager</li>
            <li><i class="fa-solid fa-check"></i>Shared glossaries and translation API</li>
          </ul>
        </div>
      </div>
      @endfeature

    </div>
  </div>
</section>

<!-- =========================================================
     ESTIMATOR
========================================================== -->
<section class="section estimator-section" id="estimate">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="section-head">
          <h2>Estimate your total</h2>
          <p>Move the slider to your document size. The price you see here is the price at checkout.</p>
        </div>
      </div>
    </div>

    <div class="estimator">
      <div class="row g-0">
        <div class="col-lg-7">
          <div class="est-controls">
            <div class="est-block">
              <span class="est-label">Service</span>
              <div class="segmented" role="radiogroup" aria-label="Service">
                <input type="radio" class="btn-check" name="estService" id="estCertified" value="certified" checked>
                <label for="estCertified">Certified</label>
                <input type="radio" class="btn-check" name="estService" id="estStandard" value="standard">
                <label for="estStandard">Standard</label>
              </div>
            </div>

            <div class="est-block">
              <div class="est-range-head">
                <label class="est-label" for="estRange" id="estRangeLabel">Number of pages</label>
                <output class="est-value" id="estValue" for="estRange">3 pages</output>
              </div>
              <input type="range" class="est-range" id="estRange" min="1" max="30" step="1" value="3">
              <div class="est-scale"><span id="estMin">1</span><span id="estMax">30</span></div>
              <div class="est-mini d-lg-none" aria-hidden="true">Estimated total <strong id="estMini">$66.00</strong></div>
            </div>

            <div class="est-block">
              <span class="est-label">Delivery</span>
              <div class="segmented" role="radiogroup" aria-label="Delivery">
                <input type="radio" class="btn-check" name="estSpeed" id="estSpeedStd" value="standard" checked>
                <label for="estSpeedStd">Standard</label>
                <input type="radio" class="btn-check" name="estSpeed" id="estSpeedRush" value="rush">
                <label for="estSpeedRush">Rush +{{ $prices['rush_percent'] }}%</label>
              </div>
            </div>

            <div class="est-block est-addons">
              <span class="est-label">Add-ons</span>
              <div class="est-checks">
                <input type="checkbox" class="btn-check" id="estNotary" autocomplete="off">
                <label class="est-chip" for="estNotary"><i class="fa-solid fa-certificate"></i>Notarization {{ $prices['notarization'] }}</label>
                <input type="checkbox" class="btn-check" id="estApostille" autocomplete="off">
                <label class="est-chip" for="estApostille"><i class="fa-solid fa-globe"></i>Apostille {{ $prices['apostille'] }}</label>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="est-result">
            <span class="est-result-label">Estimated total</span>
            <strong class="est-total" id="estTotal">$66.00</strong>
            <span class="est-breakdown" id="estBreakdown">3 pages × {{ $prices['certified'] }}</span>
            <ul class="est-facts list-unstyled">
              <li><i class="fa-regular fa-clock"></i><span id="estEta">Ready in about 24 hours</span></li>
              <li><i class="fa-solid fa-shield-halved"></i><span>Acceptance guarantee included</span></li>
              <li><i class="fa-solid fa-rotate"></i><span>Free revisions</span></li>
            </ul>
            <a href="{{ route('order') }}" class="btn btn-white btn-lg w-100" id="estOrder">Order at this price</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ADD-ONS
========================================================== -->
<section class="section addons-section bg-mint">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <div class="section-head text-start mb-0">
          <h2>Add-ons and delivery</h2>
          <p>Add only what the office you're submitting to asks for. You can add these at checkout.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="price-table">
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-bolt"></i></span>
            <div class="pt-text"><strong>Rush delivery</strong><small>Ready in about 12 hours instead of 24.</small></div>
            <span class="pt-price">+{{ $prices['rush_percent'] }}%</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-certificate"></i></span>
            <div class="pt-text"><strong>Notarization</strong><small>A notary verifies the translator's signature.</small></div>
            <span class="pt-price">{{ $prices['notarization'] }}</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-globe"></i></span>
            <div class="pt-text"><strong>Apostille</strong><small>For use in another country. Notarization included.</small></div>
            <span class="pt-price">{{ $prices['apostille'] }}</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-envelope-open-text"></i></span>
            <div class="pt-text"><strong>Printed copy, priority mail</strong><small>Signed paper copy, 2 to 3 days.</small></div>
            <span class="pt-price">{{ $prices['printed_copy'] }}</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-truck-fast"></i></span>
            <div class="pt-text"><strong>Printed copy, overnight</strong><small>Next business day in the US.</small></div>
            <span class="pt-price">{{ $prices['overnight'] }}</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-plane"></i></span>
            <div class="pt-text"><strong>Printed copy, international</strong><small>Express courier, 3 to 5 days.</small></div>
            <span class="pt-price">{{ $prices['international'] }}</span>
          </div>
          <div class="pt-row">
            <span class="pt-icon"><i class="fa-solid fa-table-cells"></i></span>
            <div class="pt-text"><strong>Desktop publishing</strong><small>Complex layouts rebuilt in Word or InDesign.</small></div>
            <span class="pt-price">from $8 <small>/page</small></span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     COMPARE
========================================================== -->
<section class="section compare-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="section-head">
          <h2>Certified or standard?</h2>
          <p>If an office will review your translation, choose certified. If you need to read, edit or publish it, choose standard.</p>
        </div>
      </div>
    </div>

    <div class="compare-wrap">
      <table class="compare-table">
        <caption class="visually-hidden">Comparison of certified and standard translation</caption>
        <thead>
          <tr>
            <th scope="col">What you get</th>
            <th scope="col" class="is-featured">Certified</th>
            <th scope="col">Standard</th>
          </tr>
        </thead>
        <tbody>
          <tr><th scope="row">Price</th><td class="is-featured"><strong>{{ $prices['certified'] }}</strong> per page</td><td><strong>{{ $prices['standard'] }}</strong> per word</td></tr>
          <tr><th scope="row">Signed certificate of accuracy</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-minus no" aria-label="No"></i></td></tr>
          <tr><th scope="row">Accepted by USCIS and courts</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-minus no" aria-label="No"></i></td></tr>
          <tr><th scope="row">Second-linguist review</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td>Optional</td></tr>
          <tr><th scope="row">File you receive</th><td class="is-featured">Signed PDF</td><td>Editable Word file</td></tr>
          <tr><th scope="row">Notarization and apostille</th><td class="is-featured">Available</td><td><i class="fa-solid fa-circle-minus no" aria-label="Not available"></i></td></tr>
          <tr><th scope="row">Standard delivery</th><td class="is-featured">24 hours, up to 3 pages</td><td>24 hours, up to 1,500 words</td></tr>
          <tr><th scope="row">Free revisions</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>
@feature('business_accounts') {{-- switched off: config/features.php --}}

<!-- =========================================================
     VOLUME
========================================================== -->
<section class="section volume-section bg-ink">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>Lower rates as your volume grows</h2>
          <p>Business accounts pay less per certified page as monthly volume grows. Rates reset each calendar month.</p>
          <a href="{{ url('/contact') }}?topic=business" class="btn btn-brand mt-2">Get a business quote</a>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="tiers">
          <div class="tier">
            <span class="tier-range">1 to 49 pages</span>
            <strong>{{ $prices['certified'] }}</strong><small>per page</small>
          </div>
          <div class="tier">
            <span class="tier-range">50 to 199 pages</span>
            <strong>$19</strong><small>per page</small>
            <span class="tier-save">Save 14%</span>
          </div>
          <div class="tier tier-best">
            <span class="tier-range">200+ pages</span>
            <strong>$17</strong><small>per page</small>
            <span class="tier-save">Save 23%</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endfeature

<!-- =========================================================
     PRICING FAQ
========================================================== -->
<section class="section faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <div class="section-head text-start">
          <h2>Pricing questions</h2>
          <p>Still unsure about your total? <a href="{{ url('/contact') }}">Ask us</a> and we'll quote it for free.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="pricingFaq">
@if ($faqs->isNotEmpty())
          @include('partials.frontend.page-faq', ['accordionId' => 'pricingFaq'])
@else
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#pf1" aria-expanded="true">How do you count a page?</button></h3>
            <div id="pf1" class="accordion-collapse collapse show" data-bs-parent="#pricingFaq"><div class="accordion-body">One page is one side of a document with up to 250 words. The back of a certificate counts only if it has text that needs translating. We confirm the count before we start.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf2" aria-expanded="false">Are there any fees that aren't shown here?</button></h3>
            <div id="pf2" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">No. Taxes, where they apply, are shown before you pay. There are no rush fees on standard delivery and no charge for revisions.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf3" aria-expanded="false">Do some languages cost more?</button></h3>
            <div id="pf3" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">No. All 70+ languages have the same price. Rare language pairs may take an extra day, and we tell you before you pay.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf4" aria-expanded="false">Which payment methods do you accept?</button></h3>
            <div id="pf4" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">Visa, Mastercard, American Express, PayPal and bank transfer.@feature('business_accounts') Business accounts can pay by monthly invoice.@endfeature</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#pf5" aria-expanded="false">What if you miss my delivery time?</button></h3>
            <div id="pf5" class="accordion-collapse collapse" data-bs-parent="#pricingFaq"><div class="accordion-body">You get a full refund, and you still keep the translation.</div></div>
          </div>
        
@endif
      </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     CTA
========================================================== -->
<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8">
          <h2>See your exact price in under a minute</h2>
          <p>Upload your document and the total appears before you pay.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="cta-btns">
            <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
            <a href="{{ url('/contact') }}" class="btn btn-outline-white btn-lg">Contact us</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/pricing.js') }}"></script>
@endpush
