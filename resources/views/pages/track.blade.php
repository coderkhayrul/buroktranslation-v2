@extends('layouts.frontend')

@section('title', 'Track Your Order | Burok Translation')
@section('meta_description', 'Enter your order number and email to see where your translation is, right now.')
@section('body_class', 'page-track')

@section('content')

<section class="track-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center">
      <div class="col-lg-8 col-xl-7">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><span>Help</span></li>
            <li class="breadcrumb-item active" aria-current="page">Track an order</li>
          </ol>
        </nav>
        <h1 class="page-title text-center">Track your order</h1>
        <p class="page-lead text-center mx-auto">Enter your order number and email to see where your translation is, right now.</p>

        <form class="track-form" id="trackForm" method="POST" action="{{ route('track.lookup') }}" novalidate>
          @csrf
          <div class="row g-3">
            <div class="col-md-5 field">
              <label class="form-label" for="tOrder">Order number</label>
              <div class="input-icon">
                <i class="fa-solid fa-hashtag"></i>
                <input type="text" class="form-control" id="tOrder" name="order" value="{{ $initial['number'] ?? request('order') }}" maxlength="12" placeholder="BT-123456" autocomplete="off" autocapitalize="characters" spellcheck="false">
              </div>
              <div class="field-error">Order numbers look like BT-123456.</div>
            </div>
            <div class="col-md-7 field">
              <label class="form-label" for="tEmail">Email used for the order</label>
              <div class="input-icon">
                <i class="fa-regular fa-envelope"></i>
                <input type="email" class="form-control" id="tEmail" name="email" maxlength="190" placeholder="name@example.com" autocomplete="email" inputmode="email">
              </div>
              <div class="field-error">Enter a valid email, like name@example.com.</div>
            </div>
          </div>
          <button type="submit" class="btn btn-brand btn-lg w-100" id="trackBtn"><i class="fa-solid fa-magnifying-glass"></i>Track order</button>
          <p class="track-hint"><i class="fa-regular fa-lightbulb"></i>Your order number is in the confirmation email.</p>
          <div class="auth-alert" id="trackAlert" role="alert"></div>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- result (filled in by track.js) -->
<section class="track-result-section" id="trackResult" hidden>
  <div class="container">
    <div class="row g-4 g-xl-5">
      <div class="col-lg-8">
        <div class="track-card">
          <div class="track-head">
            <div>
              <small>Order</small>
              <h2 id="rNumber">BT-000000</h2>
            </div>
            <span class="track-badge" id="rBadge">In progress</span>
          </div>

          <div class="track-eta" id="rEtaBox">
            <i class="fa-regular fa-clock"></i>
            <div><small id="rEtaLabel">Estimated delivery</small><strong id="rEta"></strong></div>
            <div class="track-countdown" id="rCountdown" aria-live="off"></div>
          </div>

          <div class="track-bar" aria-hidden="true"><span id="rBar"></span></div>

          <ol class="track-steps list-unstyled" id="rSteps"></ol>
        </div>

        <div class="track-card track-files">
          <h3>Files</h3>
          <ul class="list-unstyled" id="rFiles"></ul>
          <div class="track-actions">
            <button type="button" class="btn btn-brand" id="rPay" hidden><i class="fa-solid fa-lock"></i>Complete payment</button>
            <button type="button" class="btn btn-brand" id="rDownload" disabled><i class="fa-solid fa-download"></i>Download translation</button>
            <button type="button" class="btn btn-outline-ink" id="rAddFiles"><i class="fa-solid fa-plus"></i>Add files</button>
            <a href="{{ url('/contact') }}?topic=order" class="btn btn-outline-ink" id="rChanges"><i class="fa-regular fa-pen-to-square"></i>Request changes</a>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <aside class="track-aside">
          <div class="summary-card">
            <h3>Order details</h3>
            <dl class="summary-list" id="rDetails"></dl>
          </div>
          <div class="summary-card track-notify">
            <h3>Updates</h3>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="nEmail" checked>
              <label class="form-check-label" for="nEmail">Email me at each step</label>
            </div>
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="nSms">
              <label class="form-check-label" for="nSms">Text me when it's ready</label>
            </div>
            <small class="news-msg" id="nMsg" role="status"></small>
          </div>
          <div class="help-card">
            <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?w=120&h=120&fit=crop" alt="Support agent">
            <div><strong>Questions about this order?</strong><a href="tel:{{ preg_replace('/[^\d+]/', '', $supportPhone) }}">{{ $supportPhone }}</a></div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</section>

<section class="section track-help">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-regular fa-envelope-open"></i></div><h3>Can't find your order number?</h3><p>Search your inbox for "Burok". It's in the subject line of your confirmation email.</p></div></div>
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-regular fa-user"></i></div><h3>Have an account?</h3><p><a href="{{ route('login') }}">Log in</a> to see every order, download files again and reorder in a few taps.</p></div></div>
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-regular fa-circle-question"></i></div><h3>Other questions</h3><p>Delivery times, revisions and refunds are all covered in the <a href="{{ url('/faq') }}">FAQ</a>.</p></div></div>
    </div>
  </div>
</section>

@endsection

@push('modals')

<input type="file" id="addFilesInput" class="visually-hidden" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" aria-hidden="true" tabindex="-1">
<div class="copy-toast" id="copyToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span>Done</span></div>
@endpush

@push('scripts')
<script>window.BUROK_TRACK = {!! json_encode(['initial' => $initial, 'fresh' => request()->boolean('new'), 'flash' => session('status'), 'flashError' => session('payment_error')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};</script>
<script src="{{ asset('frontend/js/track.js') }}"></script>
@endpush
