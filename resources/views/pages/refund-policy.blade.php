@extends('layouts.frontend')

@section('body_class', 'page-legal')

@section('content')
<!-- =========================================================
     LEGAL PAGE HEADER (common layout for all policy pages)
========================================================== -->
<section class="legal-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb page-crumb">
        <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
        <li class="breadcrumb-item"><span>Legal</span></li>
        <li class="breadcrumb-item active" aria-current="page">Refund policy</li>
      </ol>
    </nav>
    <h1 class="page-title">Refund policy</h1>
    @if ($legal && $legal['lead'])
    <p class="page-lead">{{ $legal['lead'] }}</p>
    @else
    <p class="page-lead">When you can cancel, when we refund you, and how to ask. Written in plain language, because you shouldn't need a lawyer to understand it.</p>
    @endif
    @if ($legal)
    <ul class="legal-dates list-unstyled">
      <li><i class="fa-regular fa-calendar"></i>Last updated <time datetime="{{ $legal['updated']->toDateString() }}">{{ $legal['updated']->format('F j, Y') }}</time></li>
      <li><i class="fa-regular fa-calendar-check"></i>Effective <time datetime="{{ $legal['effective']->toDateString() }}">{{ $legal['effective']->format('F j, Y') }}</time></li>
    </ul>
    @else
    <ul class="legal-dates list-unstyled">
      <li><i class="fa-regular fa-calendar"></i>Last updated <time datetime="2026-12-01">December 1, 2026</time></li>
      <li><i class="fa-regular fa-calendar-check"></i>Effective <time datetime="2026-12-01">December 1, 2026</time></li>
    </ul>
    @endif
    <nav class="legal-tabs" aria-label="Policies">
          <a href="{{ url('/refund-policy') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-rotate-left"></i>Refund policy</a>
          <a href="{{ url('/privacy-policy') }}" class="legal-tab"><i class="fa-solid fa-user-shield"></i>Privacy policy</a>
          <a href="{{ url('/terms') }}" class="legal-tab"><i class="fa-solid fa-file-contract"></i>Terms of service</a>
    </nav>
  </div>
</section>

<!-- =========================================================
     LEGAL CONTENT + SIDEBAR
========================================================== -->
<section class="legal-section">
  <div class="container">
    <div class="row g-4 g-xl-5">

      <div class="col-lg-4 col-xl-3 order-lg-2">
        <aside class="legal-aside">
          <details class="legal-toc" open>
            <summary><i class="fa-solid fa-list-ul"></i>On this page</summary>
            <ol class="toc-list" data-toc></ol>
          </details>
          <div class="legal-actions d-none d-lg-flex">
            <button type="button" class="btn btn-outline-ink w-100" data-print><i class="fa-solid fa-print"></i>Print or save as PDF</button>
          </div>
          <div class="legal-others d-none d-lg-block">
            <h3>Policies</h3>
            <ul class="list-unstyled">
              <li><a href="{{ url('/refund-policy') }}" class="active" aria-current="page"><i class="fa-solid fa-rotate-left"></i>Refund policy</a></li>
              <li><a href="{{ url('/privacy-policy') }}"><i class="fa-solid fa-user-shield"></i>Privacy policy</a></li>
              <li><a href="{{ url('/terms') }}"><i class="fa-solid fa-file-contract"></i>Terms of service</a></li>
            </ul>
          </div>
        </aside>
      </div>

      <div class="col-lg-8 col-xl-9 order-lg-1">
        <article class="legal-body" id="legalBody">
@if ($legal)
          @if ($legal['intro'] !== '')
          <div>{!! $legal['intro'] !!}</div>
          @endif
          @foreach ($legal['sections'] as $section)
          <section class="legal-sec" id="{{ $section['id'] }}">
            <h2><span class="sec-num">{{ $loop->iteration }}.</span>{{ $section['heading'] }}<a href="#{{ $section['id'] }}" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            {!! $section['html'] !!}
          </section>
          @endforeach
@else
          <div class="legal-summary">
            <h2 class="summary-title"><i class="fa-solid fa-bolt"></i>The short version</h2>
            <ul class="list-unstyled">
              <li><i class="fa-solid fa-check"></i><span>Cancel for free any time before a translator starts.</span></li>
              <li><i class="fa-solid fa-check"></i><span>If we miss your delivery time, you get a full refund and keep the translation.</span></li>
              <li><i class="fa-solid fa-check"></i><span>If an office rejects a certified translation, we fix it free or refund you in full.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Revisions are always free, so you never pay twice for the same document.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Refunds go back to your original payment method within 5 to 10 business days.</span></li>
            </ul>
            <p class="summary-note">This summary is for convenience. The full policy below is what applies.</p>
          </div>

          <section class="legal-sec" id="cancellations">
            <h2><span class="sec-num">1.</span>Cancelling an order<a href="#cancellations" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>You can cancel your order from your account or by emailing us with your order number.</p>
            <div class="table-wrap">
              <table class="article-table">
                <thead><tr><th scope="col">When you cancel</th><th scope="col">What you get back</th></tr></thead>
                <tbody>
                <tr><td>Before a translator is assigned</td><td>100% of the order total</td></tr>
                <tr><td>After work has started</td><td>The value of the pages not yet translated</td></tr>
                <tr><td>After delivery</td><td>No cancellation refund. See the sections below for refunds after delivery.</td></tr>
                </tbody>
              </table>
            </div>
          </section>

          <section class="legal-sec" id="late">
            <h2><span class="sec-num">2.</span>Late delivery<a href="#late" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Every order shows a delivery time before you pay. If we deliver after that time, you get a <strong>full refund of the translation fee</strong>, and you keep the translation.</p>
            <p>Delays caused by unreadable files, missing pages or questions we need you to answer pause the clock until you reply. We always tell you by email when the clock is paused.</p>
          </section>

          <section class="legal-sec" id="guarantee">
            <h2><span class="sec-num">3.</span>Acceptance guarantee<a href="#guarantee" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Our certified translations are guaranteed to be accepted by USCIS and by the courts, universities and government offices they are prepared for.</p>
            <p>If an office rejects a certified translation because of the translation itself, send us the rejection notice within 90 days of delivery. We will:</p>
            <ul>
              <li>correct and re-issue the translation free of charge, usually within 24 hours, or</li>
              <li>refund the full translation fee if a correction can't resolve the issue.</li>
            </ul>
            <div class="callout"><i class="fa-solid fa-circle-info"></i><div><strong>What the guarantee doesn't cover</strong><p>Rejections for reasons unrelated to the translation, such as an expired original document, a missing application form or a change in the office's own rules.</p></div></div>
          </section>

          <section class="legal-sec" id="quality">
            <h2><span class="sec-num">4.</span>Errors and revisions<a href="#quality" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>If you find an error, or need a name spelled differently, tell us and we'll correct it at no cost. There is no limit on revisions for the document you ordered.</p>
            <p>If a translation still doesn't meet the quality we promise after two rounds of revisions, you can ask for a partial or full refund instead.</p>
          </section>

          <section class="legal-sec" id="not-covered">
            <h2><span class="sec-num">5.</span>When refunds don&#x27;t apply<a href="#not-covered" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <ul>
              <li>You uploaded the wrong document or the wrong language pair, and the work was already done.</li>
              <li>You ordered a standard translation and the office required a certified one. We'll upgrade it for the price difference instead.</li>
              <li>Add-ons that were already completed, such as notarization, apostille or shipped printed copies.</li>
              <li>Requests made more than 90 days after delivery.</li>
            </ul>
          </section>

          <section class="legal-sec" id="how-to">
            <h2><span class="sec-num">6.</span>How to request a refund<a href="#how-to" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <ol class="article-steps">
              <li><strong>Email</strong> {{ $site['support_email'] }}, or use the form on our <a href="{{ url('/contact') }}">contact page</a>.</li>
              <li><strong>Include</strong> your order number and the reason. For a rejection, attach the notice.</li>
              <li><strong>We reply</strong> within 2 business days with a decision.</li>
            </ol>
          </section>

          <section class="legal-sec" id="timing">
            <h2><span class="sec-num">7.</span>How refunds are paid<a href="#timing" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Approved refunds go back to the payment method you used. Card refunds usually appear within 5 to 10 business days, depending on your bank. PayPal refunds are usually faster.</p>
            <p>If you paid by bank transfer, we refund to the same account. Any bank fees charged to us for the return transfer are not deducted from your refund.</p>
          </section>

          @feature('business_accounts') {{-- switched off: config/features.php --}}
          <section class="legal-sec" id="business">
            <h2><span class="sec-num">8.</span>Business accounts<a href="#business" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Business accounts that pay by monthly invoice receive refunds as a credit note on the next invoice, unless a cash refund is agreed in writing.</p>
          </section>
          @endfeature

          <section class="legal-sec" id="changes">
            <h2><span class="sec-num">{{ config('features.business_accounts') ? 9 : 8 }}.</span>Changes to this policy<a href="#changes" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We may update this policy. The version that applies is the one in force on the day you placed your order. We'll show the date of the latest change at the top of this page.</p>
          </section>

          <div class="legal-contact">
            <span class="legal-contact-icon"><i class="fa-regular fa-envelope"></i></span>
            <div>
              <h2>Questions about this policy?</h2>
              <p>Email <a href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a> or <a href="{{ url('/contact') }}">contact our team</a>. We reply within 2 business days.</p>
            </div>
          </div>

          <div class="legal-print-mobile d-lg-none">
            <button type="button" class="btn btn-outline-ink w-100" data-print><i class="fa-solid fa-print"></i>Print or save as PDF</button>
          </div>
        @endif
        </article>
      </div>

    </div>
  </div>
</section>
@endsection

@push('modals')
<!-- copy-link toast -->
<div class="copy-toast" id="copyToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span>Link copied</span></div>
@endpush

@push('scripts')
<script src="{{ asset('frontend/js/legal.js') }}"></script>
@endpush
