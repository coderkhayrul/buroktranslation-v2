@extends('layouts.frontend')

@section('body_class', 'page-service page-certified')

@section('content')
<!-- =========================================================
     HERO
========================================================== -->
<section class="svc-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ url('/pricing') }}">Services</a></li>
            <li class="breadcrumb-item active" aria-current="page">Certified translation</li>
          </ol>
        </nav>
        <h1 class="page-title">Certified translation that offices accept the first time</h1>
        <p class="page-lead">A word-for-word translation with a signed certificate of accuracy, formatted to match your original. Accepted by USCIS, courts, universities and embassies, with a guarantee.</p>
        <div class="svc-price-row">
          <div class="svc-price"><strong>{{ $prices['certified'] }}</strong><span>per page</span></div>
          <ul class="svc-price-notes list-unstyled">
            <li><i class="fa-solid fa-check"></i>Ready in 24 hours</li>
            <li><i class="fa-solid fa-check"></i>No minimum order</li>
          </ul>
        </div>
        <div class="about-hero-cta">
          <a href="{{ route('order') }}?service=certified" class="btn btn-brand btn-lg">Order certified translation</a>
          <a href="#sample" class="btn btn-outline-ink btn-lg">See a sample</a>
        </div>
      </div>

      <div class="col-lg-6">
        <!-- sample certificate (also used in the annotated section) -->
        <div class="cert-stage">
          <div class="cert-paper cert-back" aria-hidden="true"></div>
          <div class="cert-paper">
            <div class="cert-top">
              <span class="cert-logo"><img src="{{ asset('frontend/img/') }}favicon.svg" alt="" width="28" height="28">Burok Translation</span>
              <span class="cert-id">Order BT-482913</span>
            </div>
            <h2 class="cert-title">Certificate of Translation Accuracy</h2>
            <p class="cert-text">I, <strong>Elena Márquez</strong>, certify that I am competent to translate from <strong>Spanish</strong> into <strong>English</strong>, and that the attached translation of the <strong>Birth Certificate</strong> (2 pages) is complete and accurate to the best of my knowledge and ability.</p>
            <div class="cert-lines" aria-hidden="true"><span></span><span></span><span style="width:70%"></span></div>
            <div class="cert-sign">
              <div>
                <svg viewBox="0 0 120 40" width="120" height="40" aria-hidden="true"><path class="sig-path" d="M4 28c8-14 14-20 18-14s-6 16 2 14 10-18 16-16-2 16 6 14 8-12 14-10 0 10 8 8 12-8 18-8 10 4 16 2" fill="none" stroke="#0E2A1F" stroke-width="2" stroke-linecap="round"/></svg>
                <small>Elena Márquez, ATA member 274511</small>
              </div>
              <div class="cert-date"><small>Date</small><strong>December 12, 2026</strong></div>
            </div>
            <div class="stamp cert-stamp" aria-hidden="true">
              <svg viewBox="0 0 120 120" width="104" height="104">
                <defs><path id="certCircle" d="M60,60 m-44,0 a44,44 0 1,1 88,0 a44,44 0 1,1 -88,0"/></defs>
                <circle cx="60" cy="60" r="56" fill="none" stroke="#1C995E" stroke-width="3"/>
                <circle cx="60" cy="60" r="34" fill="none" stroke="#1C995E" stroke-width="1.5"/>
                <text font-size="11" font-weight="700" letter-spacing="2.6" fill="#1C995E"><textPath href="#certCircle">CERTIFIED TRANSLATION • BUROK •</textPath></text>
                <path d="M47 61l9 9 17-19" fill="none" stroke="#1C995E" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </div>
          </div>
          <div class="float-chip cert-chip"><i class="fa-solid fa-shield-halved"></i><span>Acceptance <strong>guaranteed</strong></span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     ACCEPTED BY
========================================================== -->
<section class="accepted-strip">
  <div class="container">
    <div class="accepted-inner">
      <span class="accepted-label">Accepted by</span>
      <ul class="accepted-list list-unstyled">
        <li><i class="fa-solid fa-flag-usa"></i>USCIS</li>
        <li><i class="fa-solid fa-passport"></i>Embassies and consulates</li>
        <li><i class="fa-solid fa-building-columns"></i>Universities and WES</li>
        <li><i class="fa-solid fa-gavel"></i>Courts</li>
        <li><i class="fa-solid fa-landmark"></i>Banks and DMVs</li>
      </ul>
    </div>
  </div>
</section>

<!-- =========================================================
     INCLUDED
========================================================== -->
<section class="section svc-included">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Everything included in {{ $prices['certified'] }} a page</h2>
          <p>No extra charges for the certificate, the review or revisions.</p>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-file-signature"></i></div><h3>Signed certificate</h3><p>A statement of accuracy, signed and dated by a certified translator.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-user-check"></i></div><h3>Second-linguist review</h3><p>Every name, date and number is checked by a second translator.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-table-columns"></i></div><h3>Matching layout</h3><p>Stamps, seals and tables placed where they are on your original.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-file-pdf"></i></div><h3>Digital PDF</h3><p>Ready to upload to online applications, delivered by email.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-rotate"></i></div><h3>Free revisions</h3><p>Need a spelling changed? We update and re-sign it at no cost.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-shield-halved"></i></div><h3>Acceptance guarantee</h3><p>If an office rejects it, we fix it free or refund you in full.</p></div></div>
    </div>
  </div>
</section>

<!-- =========================================================
     ANNOTATED SAMPLE
========================================================== -->
<section class="section sample-section bg-mint" id="sample">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-6">
        <div class="annot-doc">
          <div class="cert-paper cert-flat">
            <div class="cert-top">
              <span class="cert-logo"><img src="{{ asset('frontend/img/') }}favicon.svg" alt="" width="28" height="28">Burok Translation</span>
              <span class="cert-id">Order BT-482913 <b class="hotspot" data-spot="5">5</b></span>
            </div>
            <h2 class="cert-title">Certificate of Translation Accuracy</h2>
            <p class="cert-text">I, Elena Márquez, certify that I am competent to translate from Spanish into English <b class="hotspot" data-spot="1">1</b>, and that the attached translation of the Birth Certificate (2 pages) <b class="hotspot" data-spot="4">4</b> is complete and accurate to the best of my knowledge and ability.</p>
            <div class="cert-sign">
              <div>
                <svg viewBox="0 0 120 40" width="110" height="36" aria-hidden="true"><path d="M4 28c8-14 14-20 18-14s-6 16 2 14 10-18 16-16-2 16 6 14 8-12 14-10 0 10 8 8 12-8 18-8 10 4 16 2" fill="none" stroke="#0E2A1F" stroke-width="2" stroke-linecap="round"/></svg>
                <small>Elena Márquez, ATA member 274511 <b class="hotspot" data-spot="3">3</b></small>
              </div>
              <div class="cert-date"><small>Date <b class="hotspot" data-spot="2">2</b></small><strong>December 12, 2026</strong></div>
            </div>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="section-head text-start mb-4">
          <h2>What's on your certificate</h2>
          <p>Every certificate has the five details officials look for. Hover or tap a point to find it on the sample.</p>
        </div>
        <ol class="annot-list list-unstyled">
          <li data-spot="1"><span>1</span><div><strong>Statement of competence and accuracy</strong><p>The wording USCIS and most courts ask for, in plain English.</p></div></li>
          <li data-spot="2"><span>2</span><div><strong>Signature and date</strong><p>Signed by the translator who did the work, dated the day it's delivered.</p></div></li>
          <li data-spot="3"><span>3</span><div><strong>Translator's credentials</strong><p>Name and professional membership number, so it can be checked.</p></div></li>
          <li data-spot="4"><span>4</span><div><strong>Document and page count</strong><p>Ties the certificate to the exact document it covers.</p></div></li>
          <li data-spot="5"><span>5</span><div><strong>Order number for verification</strong><p>Any office can email us to confirm the certificate is genuine.</p></div></li>
        </ol>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     DOCUMENTS
========================================================== -->
<section class="section svc-docs">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>Documents we certify every day</h2>
          <p>If it's official and not in the language you need, we can certify it. These are the most common.</p>
          <a href="{{ route('order') }}?service=certified" class="btn btn-brand mt-2">Upload your document</a>
        </div>
      </div>
      <div class="col-lg-7">
        <ul class="doc-chips list-unstyled">
          @foreach ($documentChips as $document)
          <li><i class="fa-solid {{ $document->icon ?: 'fa-file-lines' }}"></i>{{ $document->name }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     HOW IT WORKS + PRICING
========================================================== -->
<section class="section svc-price-section bg-ink">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-6">
        <div class="section-head text-start">
          <h2>Ordered in two minutes, delivered tomorrow</h2>
        </div>
        <ol class="dark-steps list-unstyled">
          <li><span>1</span><div><strong>Upload a scan or photo</strong><p>Every page, front and back. Phone photos are fine.</p></div></li>
          <li><span>2</span><div><strong>A certified linguist translates</strong><p>Then a second linguist checks every detail.</p></div></li>
          <li><span>3</span><div><strong>Download your signed PDF</strong><p>Printed and notarized copies ship the same day if you need them.</p></div></li>
        </ol>
      </div>
      <div class="col-lg-6">
        <div class="price-panel">
          <div class="price-panel-head">
            <span>Certified translation</span>
            <div class="svc-price"><strong>{{ $prices['certified'] }}</strong><span>per page</span></div>
          </div>
          <ul class="price-panel-list list-unstyled">
            <li><span>Rush delivery, 12 hours</span><strong>+{{ $prices['rush_percent'] }}%</strong></li>
            <li><span>Notarization</span><strong>{{ $prices['notarization'] }}</strong></li>
            <li><span>Apostille, notarization included</span><strong>{{ $prices['apostille'] }}</strong></li>
            <li><span>Printed copy by mail</span><strong>from {{ $prices['printed_copy'] }}</strong></li>
          </ul>
          <a href="{{ route('order') }}?service=certified" class="btn btn-brand btn-lg w-100">Order now</a>
          <a href="{{ url('/pricing') }}#estimate" class="price-panel-link">Estimate your total</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     FAQ
========================================================== -->
<section class="section faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4">
        <div class="section-head text-start">
          <h2>Certified translation questions</h2>
          <p>Not sure it's the right service? Read about <a href="{{ url('/standard') }}">standard translation</a>.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="certFaq">
@if ($faqs->isNotEmpty())
          @include('partials.frontend.page-faq', ['accordionId' => 'certFaq'])
@else
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#cf1" aria-expanded="true">What makes a translation "certified"?</button></h3>
            <div id="cf1" class="accordion-collapse collapse show" data-bs-parent="#certFaq"><div class="accordion-body">A signed statement from the translator that the translation is complete and accurate, and that they are competent in both languages. It's the certificate, not the translator's location or license, that makes it certified.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cf2" aria-expanded="false">Is a certified translation the same as a notarized one?</button></h3>
            <div id="cf2" class="accordion-collapse collapse" data-bs-parent="#certFaq"><div class="accordion-body">No. Certification vouches for the translation. Notarization only confirms the identity of the person who signed. USCIS doesn't need notarization, but some courts and foreign offices do, so we offer it as an add-on.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cf3" aria-expanded="false">Can I get a paper copy?</button></h3>
            <div id="cf3" class="accordion-collapse collapse" data-bs-parent="#certFaq"><div class="accordion-body">Yes. Add a printed copy at checkout and we ship a signed paper version the day your translation is ready, by priority mail, overnight courier or international express.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cf4" aria-expanded="false">How do you translate names?</button></h3>
            <div id="cf4" class="accordion-collapse collapse" data-bs-parent="#certFaq"><div class="accordion-body">Tell us the spelling you use on your passport and other forms, and we'll use it. If you don't, we follow standard transliteration and you can ask for a change, free of charge.</div></div>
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
          <h2>Get your certified translation by tomorrow</h2>
          <p>{{ $prices['certified'] }} per page, signed, reviewed and guaranteed.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="cta-btns">
            <a href="{{ route('order') }}?service=certified" class="btn btn-white btn-lg">Start your order</a>
            <a href="{{ url('/contact') }}" class="btn btn-outline-white btn-lg">Ask a question</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/service.js') }}"></script>
@endpush
