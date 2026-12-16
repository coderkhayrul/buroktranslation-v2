@extends('layouts.frontend')

@section('body_class', 'page-contact')

@section('content')
<!-- =========================================================
     PAGE HEADER
========================================================== -->
<section class="page-hero page-hero-contact">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row">
      <div class="col-lg-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Contact</li>
          </ol>
        </nav>
        <h1 class="page-title">Talk to a real person, any time</h1>
        <p class="page-lead">Our support team works around the clock. Most messages get a reply within 10 minutes.</p>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     CONTACT CHANNELS
========================================================== -->
<section class="channels-section">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <div class="col-12 col-sm-6 col-lg-3">
        <a href="{{ $site['phone_href'] }}" class="channel-card">
          <span class="channel-icon"><i class="fa-solid fa-phone"></i></span>
          <strong>Call us</strong>
          <span class="channel-detail">{{ $site['support_phone'] }}</span>
          <small>24 hours, 7 days</small>
        </a>
      </div>
      <div class="col-12 col-sm-6 col-lg-3">
        <a href="mailto:{{ $site['support_email'] }}" class="channel-card">
          <span class="channel-icon"><i class="fa-solid fa-envelope"></i></span>
          <strong>Email</strong>
          <span class="channel-detail">{{ $site['support_email'] }}</span>
          <small>Reply within 1 hour</small>
        </a>
      </div>
      <div class="col-12 col-sm-6 col-lg-3">
        <a href="#" class="channel-card">
          <span class="channel-icon"><i class="fa-brands fa-whatsapp"></i></span>
          <strong>WhatsApp</strong>
          <span class="channel-detail">{{ $site['support_phone'] }}</span>
          <small>Send photos of documents</small>
        </a>
      </div>
      <div class="col-12 col-sm-6 col-lg-3">
        <a href="#contactForm" class="channel-card">
          <span class="channel-icon"><i class="fa-regular fa-comments"></i></span>
          <strong>Message us</strong>
          <span class="channel-detail">Use the form below</span>
          <small>Reply within 10 minutes</small>
        </a>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     FORM + OFFICE
========================================================== -->
<section class="section contact-main">
  <div class="container">
    <div class="row g-4 g-xl-5">

      <div class="col-lg-7">
        <div class="contact-card" id="contactForm">
          <div id="contactFormPanel">
            <div class="step-head">
              <h2>Send us a message</h2>
              <p>Tell us what you need and we'll reply by email.</p>
            </div>

            <form id="msgForm" method="POST" action="{{ route('contact.store') }}" novalidate>
              @csrf
              <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
              <div class="row g-3">
                <div class="col-12 field">
                  <label class="form-label" for="cTopic">What can we help with?</label>
                  <select class="form-select" id="cTopic" name="topic">
                    <option value="quote">A quote for a new translation</option>
                    <option value="order">An order I've already placed</option>
                    @feature('business_accounts') {{-- switched off: config/features.php --}}
                    <option value="business">A business account</option>
                    @endfeature
                    <option value="translator">Working with Burok as a translator</option>
                    <option value="other">Something else</option>
                  </select>
                </div>
                <div class="col-12 field" id="orderNumberField" hidden>
                  <label class="form-label" for="cOrder">Order number</label>
                  <div class="input-icon">
                    <i class="fa-solid fa-hashtag"></i>
                    <input type="text" class="form-control" id="cOrder" name="order_number" placeholder="BT-123456" maxlength="40">
                  </div>
                  <div class="field-error">Enter your order number. It's in your confirmation email.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="cName">Full name</label>
                  <input type="text" class="form-control" id="cName" name="name" autocomplete="name" maxlength="120" required>
                  <div class="field-error">Enter your name.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="cEmail">Email</label>
                  <input type="email" class="form-control" id="cEmail" name="email" autocomplete="email" inputmode="email" maxlength="191" required>
                  <div class="field-error">Enter a valid email, like name@example.com.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="cPhone">Phone <span class="optional">optional</span></label>
                  <input type="tel" class="form-control" id="cPhone" name="phone" autocomplete="tel" inputmode="tel" maxlength="40">
                  <div class="field-error">Enter a valid phone number.</div>
                </div>
                <div class="col-md-6 field" id="companyRow" hidden>
                  <label class="form-label" for="cCompany">Company</label>
                  <input type="text" class="form-control" id="cCompany" name="company" autocomplete="organization" maxlength="150">
                </div>
                <div class="col-12 field">
                  <div class="label-row">
                    <label class="form-label" for="cMessage">Message</label>
                    <small class="char-count" id="charCount">0 / 1000</small>
                  </div>
                  <textarea class="form-control" id="cMessage" name="message" rows="5" maxlength="1000" required placeholder="For example: I need my birth certificate translated from Bengali to English for a USCIS application."></textarea>
                  <div class="field-error">Write a short message, at least 10 characters.</div>
                </div>
                <div class="col-12 field" id="msgErrorRow"><div class="field-error" id="msgError" role="alert"></div></div>
              </div>
              <div class="contact-submit">
                <p><i class="fa-solid fa-lock"></i>We only use your details to answer this message.</p>
                <button type="submit" class="btn btn-brand btn-lg" id="msgBtn"><i class="fa-regular fa-paper-plane"></i>Send message</button>
              </div>
            </form>
          </div>

          <div class="verify-panel" id="contactDone" hidden>
            <div class="auth-modal-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2>Message sent</h2>
            <p>Thanks, <strong id="doneName"></strong>. We'll reply to <strong id="doneEmail"></strong>, usually within 10 minutes.</p>
            <div class="verify-actions">
              <a href="{{ route('order') }}" class="btn btn-brand btn-lg w-100">Start an order</a>
              <button type="button" class="btn btn-outline-ink w-100" id="sendAnother">Send another message</button>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="office-card">
          <div class="map-frame">
            <iframe title="Map of the Burok Translation office in New York" src="https://www.google.com/maps?q=350+Fifth+Avenue,+New+York,+NY&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
          </div>
          <div class="office-body">
            <h3>Head office</h3>
            <p class="office-address"><i class="fa-solid fa-location-dot"></i>350 Fifth Avenue, Suite 4100<br>New York, NY 10118, United States</p>
            <ul class="hours list-unstyled">
              <li><span>Online support</span><strong>24 hours, every day</strong></li>
              <li><span>Office visits</span><strong>Mon to Fri, 9 AM to 6 PM</strong></li>
              <li><span>Saturday</span><strong>10 AM to 2 PM</strong></li>
              <li><span>Sunday</span><strong class="closed">Closed</strong></li>
            </ul>
            <p class="office-status" id="officeStatus"></p>
            <a href="https://www.google.com/maps/dir/?api=1&amp;destination=350+Fifth+Avenue+New+York" class="btn btn-outline-ink w-100" target="_blank" rel="noopener"><i class="fa-solid fa-diamond-turn-right"></i>Get directions</a>
          </div>
        </div>
      </div>

    </div>
  </div>
</section>

<!-- =========================================================
     OTHER OFFICES
========================================================== -->
<section class="section offices-section bg-mint">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Offices in three time zones</h2>
          <p>Drop off or collect printed translations in person. Please book a visit first.</p>
        </div>
      </div>
    </div>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="office-mini">
          <div class="office-mini-top"><span class="city-code">NYC</span><span class="local-time" data-tz="America/New_York"></span></div>
          <h3>New York</h3>
          <p>350 Fifth Avenue, Suite 4100<br>New York, NY 10118</p>
          <a href="{{ $site['phone_href'] }}"><i class="fa-solid fa-phone"></i>{{ $site['support_phone'] }}</a>
        </div>
      </div>
      <div class="col-md-4">
        <div class="office-mini">
          <div class="office-mini-top"><span class="city-code">LON</span><span class="local-time" data-tz="Europe/London"></span></div>
          <h3>London</h3>
          <p>20 Fenchurch Street, Level 12<br>London EC3M 3BY</p>
          <a href="tel:+442071234567"><i class="fa-solid fa-phone"></i>+44 20 7123 4567</a>
        </div>
      </div>
      <div class="col-md-4">
        <div class="office-mini">
          <div class="office-mini-top"><span class="city-code">DHK</span><span class="local-time" data-tz="Asia/Dhaka"></span></div>
          <h3>Dhaka</h3>
          <p>House 12, Road 11, Banani<br>Dhaka 1213, Bangladesh</p>
          <a href="tel:+8809612345678"><i class="fa-solid fa-phone"></i>+880 9612-345678</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     QUICK ANSWERS
========================================================== -->
<section class="section quick-help">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>You might find your answer here</h2>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-md-4">
        <a href="{{ route('track') }}" class="help-link"><span class="channel-icon"><i class="fa-solid fa-truck-fast"></i></span><span><strong>Track an order</strong><small>See where your translation is.</small></span></a>
      </div>
      <div class="col-md-4">
        <a href="{{ url('/pricing') }}" class="help-link"><span class="channel-icon"><i class="fa-solid fa-tags"></i></span><span><strong>See prices</strong><small>Rates, add-ons and volume pricing.</small></span></a>
      </div>
      <div class="col-md-4">
        <a href="{{ url('/faq') }}" class="help-link"><span class="channel-icon"><i class="fa-regular fa-circle-question"></i></span><span><strong>Read the FAQ</strong><small>USCIS, page counts, delivery and more.</small></span></a>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/contact.js') }}"></script>
@endpush
