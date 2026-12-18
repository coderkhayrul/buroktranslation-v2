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
        <li class="breadcrumb-item active" aria-current="page">Terms of service</li>
      </ol>
    </nav>
    <h1 class="page-title">Terms of service</h1>
    @if ($legal && $legal['lead'])
    <p class="page-lead">{{ $legal['lead'] }}</p>
    @else
    <p class="page-lead">The agreement between you and {{ $site['site_name'] }} when you use this website or place an order. Written in plain language.</p>
    @endif
    @if ($legal)
    <ul class="legal-dates list-unstyled">
      <li><i class="fa-regular fa-calendar"></i>Last updated <time datetime="{{ $legal['updated']->toDateString() }}">{{ $legal['updated']->format('F j, Y') }}</time></li>
      <li><i class="fa-regular fa-calendar-check"></i>Effective <time datetime="{{ $legal['effective']->toDateString() }}">{{ $legal['effective']->format('F j, Y') }}</time></li>
    </ul>
    @else
    <ul class="legal-dates list-unstyled">
      <li><i class="fa-regular fa-calendar"></i>Last updated <time datetime="2026-12-18">December 18, 2026</time></li>
      <li><i class="fa-regular fa-calendar-check"></i>Effective <time datetime="2026-12-18">December 18, 2026</time></li>
    </ul>
    @endif
    <nav class="legal-tabs" aria-label="Policies">
          <a href="{{ url('/refund-policy') }}" class="legal-tab"><i class="fa-solid fa-rotate-left"></i>Refund policy</a>
          <a href="{{ url('/privacy-policy') }}" class="legal-tab"><i class="fa-solid fa-user-shield"></i>Privacy policy</a>
          <a href="{{ url('/terms') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-file-contract"></i>Terms of service</a>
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
              <li><a href="{{ url('/refund-policy') }}"><i class="fa-solid fa-rotate-left"></i>Refund policy</a></li>
              <li><a href="{{ url('/privacy-policy') }}"><i class="fa-solid fa-user-shield"></i>Privacy policy</a></li>
              <li><a href="{{ url('/terms') }}" class="active" aria-current="page"><i class="fa-solid fa-file-contract"></i>Terms of service</a></li>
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
              <li><i class="fa-solid fa-check"></i><span>You see the price and delivery time before you pay.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Only upload documents you have the right to share.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Revisions are free for the document you ordered.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Your files stay confidential.</span></li>
            </ul>
            <p class="summary-note">This summary is for convenience. The full terms below are what apply.</p>
          </div>

          <section class="legal-sec" id="orders">
            <h2><span class="sec-num">1.</span>Placing an order<a href="#orders" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>You place an order by uploading your files, choosing a service and paying the price shown. You confirm that you have the right to share the documents you upload and that the details you give us are correct.</p>
          </section>

          <section class="legal-sec" id="prices">
            <h2><span class="sec-num">2.</span>Prices and payment<a href="#prices" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>The price is shown before you pay, and we start work once your payment is confirmed. Current rates are on our <a href="{{ url('/pricing') }}">pricing page</a>.</p>
          </section>

          <section class="legal-sec" id="delivery">
            <h2><span class="sec-num">3.</span>Delivery<a href="#delivery" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Every order shows a delivery time before you pay. We deliver translations electronically, and by mail when you order a printed copy.</p>
            <p>The delivery time pauses while we wait for a readable file, a missing page or an answer from you.</p>
          </section>

          <section class="legal-sec" id="revisions">
            <h2><span class="sec-num">4.</span>Revisions, cancellations and refunds<a href="#revisions" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Revisions are free for the document you ordered. Cancellations, refunds and our acceptance guarantee follow the <a href="{{ url('/refund-policy') }}">refund policy</a>.</p>
          </section>

          <section class="legal-sec" id="your-part">
            <h2><span class="sec-num">5.</span>Your part<a href="#your-part" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <ul>
              <li>Send clear, complete files.</li>
              <li>Check which type of translation the receiving office needs.</li>
              <li>Review names, dates and numbers when you receive the translation, and tell us about any error.</li>
            </ul>
          </section>

          <section class="legal-sec" id="confidentiality">
            <h2><span class="sec-num">6.</span>Confidentiality<a href="#confidentiality" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We treat every document as confidential and handle personal information as described in our <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</p>
          </section>

          <section class="legal-sec" id="acceptable-use">
            <h2><span class="sec-num">7.</span>Acceptable use<a href="#acceptable-use" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Don't upload forged documents, malware or content that breaks the law, and don't try to disrupt this website. We may refuse or cancel an order that does.</p>
          </section>

          <section class="legal-sec" id="advice">
            <h2><span class="sec-num">8.</span>No legal advice<a href="#advice" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We translate documents. We don't give legal or immigration advice, and the decision on your application is made by the office that receives it.</p>
          </section>

          <section class="legal-sec" id="changes">
            <h2><span class="sec-num">9.</span>Changes to these terms<a href="#changes" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We may update these terms. The version that applies is the one in force on the day you placed your order. We'll show the date of the latest change at the top of this page.</p>
          </section>

          <div class="legal-contact">
            <span class="legal-contact-icon"><i class="fa-regular fa-envelope"></i></span>
            <div>
              <h2>Questions about these terms?</h2>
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
