@extends('layouts.frontend')

@section('body_class', 'page-service page-standard')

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
            <li class="breadcrumb-item active" aria-current="page">Standard translation</li>
          </ol>
        </nav>
        <h1 class="page-title">Human translation that reads like it was written in English</h1>
        <p class="page-lead">For business documents, websites, letters and research. A native-speaking translator works in your file, keeps your layout and sends back an editable document.</p>
        <div class="svc-price-row">
          <div class="svc-price"><strong>{{ $prices['standard'] }}</strong><span>per word</span></div>
          <ul class="svc-price-notes list-unstyled">
            <li><i class="fa-solid fa-check"></i>{{ $prices['minimum'] }} minimum order</li>
            <li><i class="fa-solid fa-check"></i>Editable Word file</li>
          </ul>
        </div>
        <div class="about-hero-cta">
          <a href="{{ route('order') }}?service=standard" class="btn btn-brand btn-lg">Order standard translation</a>
          <a href="#count" class="btn btn-outline-ink btn-lg">Count my words</a>
        </div>
      </div>

      <div class="col-lg-6">
        <!-- editor mock: source and translation side by side -->
        <div class="editor-mock" aria-hidden="true">
          <div class="em-bar">
            <span class="em-dots"><i></i><i></i><i></i></span>
            <span class="em-file"><i class="fa-solid fa-file-word"></i>welcome-letter.docx</span>
            <span class="em-status"><i class="fa-solid fa-circle-check"></i>Reviewed</span>
          </div>
          <div class="em-cols">
            <div class="em-col">
              <span class="em-lang">ES</span>
              <p>Estimado equipo:</p>
              <p>Nos complace darles la bienvenida a nuestra oficina de Madrid. A partir del lunes, tendrán acceso a todas las herramientas del proyecto.</p>
              <p class="em-mark-src">Quedamos a su disposición para cualquier consulta.</p>
            </div>
            <div class="em-col em-target">
              <span class="em-lang em-lang-en">EN</span>
              <p>Dear team,</p>
              <p>We're delighted to welcome you to our Madrid office. From Monday, you'll have access to all of the project tools.</p>
              <p><mark>If you have any questions, we're here to help.</mark></p>
              <span class="em-note"><i class="fa-regular fa-comment"></i>Natural phrasing, not word for word</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     WHAT WE TRANSLATE
========================================================== -->
<section class="section svc-uses">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>For anything you need to read, share or publish</h2>
          <p>When no official will review it, standard translation is faster and costs less.</p>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-briefcase"></i><strong>Business documents</strong><small>Contracts for review, reports, policies</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-globe"></i><strong>Websites and apps</strong><small>Pages, product copy, help articles</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-bullhorn"></i><strong>Marketing</strong><small>Brochures, emails, presentations</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-envelope-open-text"></i><strong>Personal letters</strong><small>Family letters, emails, diaries</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-flask"></i><strong>Research</strong><small>Papers, surveys, interview notes</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-gears"></i><strong>Manuals</strong><small>User guides, safety instructions</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-closed-captioning"></i><strong>Subtitles</strong><small>SRT files and transcripts</small></div></div>
      <div class="col-6 col-lg-3"><div class="use-tile"><i class="fa-solid fa-people-arrows"></i><strong>HR and training</strong><small>Handbooks, courses, onboarding</small></div></div>
    </div>
  </div>
</section>

<!-- =========================================================
     INCLUDED + FORMATS
========================================================== -->
<section class="section svc-included bg-mint">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-6">
        <div class="section-head text-start mb-4">
          <h2>What's included</h2>
        </div>
        <ul class="included-list list-unstyled">
          <li><span><i class="fa-solid fa-user"></i></span><div><strong>A native-speaking translator</strong><p>Matched to your subject, from finance to medicine.</p></div></li>
          <li><span><i class="fa-solid fa-table-columns"></i></span><div><strong>Your formatting kept</strong><p>Headings, tables and images stay where they are.</p></div></li>
          <li><span><i class="fa-solid fa-book"></i></span><div><strong>Your terms, every time</strong><p>Send a glossary or style guide and we follow it on every order.</p></div></li>
          <li><span><i class="fa-solid fa-rotate"></i></span><div><strong>Unlimited free revisions</strong><p>Ask for changes until it reads the way you want.</p></div></li>
        </ul>
      </div>
      <div class="col-lg-6">
        <div class="formats-card">
          <h3>Files we work in</h3>
          <p>Send the original file and get the same format back.</p>
          <div class="format-chips">
            <span><i class="fa-solid fa-file-word"></i>DOCX</span>
            <span><i class="fa-solid fa-file-pdf"></i>PDF</span>
            <span><i class="fa-solid fa-file-excel"></i>XLSX</span>
            <span><i class="fa-solid fa-file-powerpoint"></i>PPTX</span>
            <span><i class="fa-solid fa-file-code"></i>HTML</span>
            <span><i class="fa-solid fa-file-lines"></i>TXT</span>
            <span><i class="fa-solid fa-closed-captioning"></i>SRT</span>
            <span><i class="fa-solid fa-pen-ruler"></i>InDesign</span>
          </div>
          <div class="formats-extra">
            <i class="fa-solid fa-table-cells"></i>
            <div><strong>Desktop publishing, from $8 a page</strong><p>Complex brochures and scanned layouts rebuilt so they look like the original.</p></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     WORD COUNTER
========================================================== -->
<section class="section counter-section" id="count">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Paste your text, see your price</h2>
          <p>Nothing you paste is saved or sent anywhere. It stays in your browser.</p>
        </div>
      </div>
    </div>
    <div class="counter-box">
      <div class="row g-0">
        <div class="col-lg-8">
          <div class="counter-input">
            <label class="visually-hidden" for="wcText">Text to translate</label>
            <textarea id="wcText" class="form-control" placeholder="Paste or type your text here"></textarea>
            <div class="counter-foot">
              <span id="wcChars">0 characters</span>
              <button type="button" class="small-btn" id="wcClear"><i class="fa-solid fa-eraser"></i>Clear</button>
            </div>
          </div>
        </div>
        <div class="col-lg-4">
          <div class="counter-result">
            <div class="cr-row"><span>Words</span><strong id="wcWords">0</strong></div>
            <div class="cr-row"><span>Delivery</span><strong id="wcEta">Paste text first</strong></div>
            <div class="cr-total"><span>Estimated price</span><strong id="wcPrice">$0.00</strong><small id="wcMin"></small></div>
            <a href="{{ route('order') }}?service=standard" class="btn btn-white btn-lg w-100" id="wcOrder">Order this translation</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     TURNAROUND
========================================================== -->
<section class="section turnaround-section bg-mint">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>How long it takes</h2>
          <p>Delivery starts when you place the order. Rush delivery cuts these times roughly in half for {{ $prices['rush_percent'] }}% more.</p>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="price-table">
          <div class="pt-row"><span class="pt-icon"><i class="fa-solid fa-gauge-high"></i></span><div class="pt-text"><strong>Up to 1,500 words</strong><small>A letter, a short report</small></div><span class="pt-price">24 hours</span></div>
          <div class="pt-row"><span class="pt-icon"><i class="fa-solid fa-gauge"></i></span><div class="pt-text"><strong>1,500 to 5,000 words</strong><small>A policy, a website section</small></div><span class="pt-price">2 to 3 days</span></div>
          <div class="pt-row"><span class="pt-icon"><i class="fa-solid fa-gauge-simple"></i></span><div class="pt-text"><strong>5,000 to 15,000 words</strong><small>A manual, a research paper</small></div><span class="pt-price">4 to 6 days</span></div>
          <div class="pt-row"><span class="pt-icon"><i class="fa-solid fa-layer-group"></i></span><div class="pt-text"><strong>More than 15,000 words</strong><small>A book, a full website</small></div><span class="pt-price"><a href="{{ url('/contact') }}?topic=quote">Get a quote</a></span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     COMPARE
========================================================== -->
<section class="section compare-section" id="compare">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8 text-center">
        <div class="section-head">
          <h2>Standard, certified or machine translation?</h2>
          <p>Choose by what happens to the document next.</p>
        </div>
      </div>
    </div>
    <div class="compare-wrap compare-3">
      <table class="compare-table">
        <caption class="visually-hidden">Comparison of standard, certified and machine translation</caption>
        <thead>
          <tr><th scope="col">&nbsp;</th><th scope="col" class="is-featured">Standard</th><th scope="col">Certified</th><th scope="col">Machine</th></tr>
        </thead>
        <tbody>
          <tr><th scope="row">Best for</th><td class="is-featured">Reading, business, publishing</td><td>Official submissions</td><td>Getting the gist</td></tr>
          <tr><th scope="row">Price</th><td class="is-featured"><strong>{{ $prices['standard'] }}</strong> per word</td><td><strong>{{ $prices['certified'] }}</strong> per page</td><td>Free</td></tr>
          <tr><th scope="row">Human translator</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-minus no" aria-label="No"></i></td></tr>
          <tr><th scope="row">Natural tone and idioms</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td>Literal by design</td><td>Often off</td></tr>
          <tr><th scope="row">Editable file</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td>Signed PDF</td><td>Varies</td></tr>
          <tr><th scope="row">Accepted by officials</th><td class="is-featured"><i class="fa-solid fa-circle-minus no" aria-label="No"></i></td><td><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-minus no" aria-label="No"></i></td></tr>
          <tr><th scope="row">Confidential</th><td class="is-featured"><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td><i class="fa-solid fa-circle-check yes" aria-label="Yes"></i></td><td>Depends on the tool</td></tr>
        </tbody>
      </table>
    </div>
    <p class="compare-hint text-center">Submitting to USCIS, a court or a university? You need <a href="{{ url('/certified') }}">certified translation</a>.</p>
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
          <h2>Standard translation questions</h2>
          <p>Have a large project? <a href="{{ url('/contact') }}?topic=quote">Ask for a quote</a>.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="stdFaq">
@if ($faqs->isNotEmpty())
          @include('partials.frontend.page-faq', ['accordionId' => 'stdFaq'])
@else
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#sf1" aria-expanded="true">How do you count words?</button></h3>
            <div id="sf1" class="accordion-collapse collapse show" data-bs-parent="#stdFaq"><div class="accordion-body">We count the words in your original file, the same way Microsoft Word does. Numbers and repeated headers count as words. You see the count and price before you pay.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sf2" aria-expanded="false">Do you use machine translation?</button></h3>
            <div id="sf2" class="accordion-collapse collapse" data-bs-parent="#stdFaq"><div class="accordion-body">No. Every word is translated by a professional human translator. Your text is never pasted into public translation tools.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sf3" aria-expanded="false">Can I upgrade to certified later?</button></h3>
            <div id="sf3" class="accordion-collapse collapse" data-bs-parent="#stdFaq"><div class="accordion-body">Yes. Contact us with your order number and we'll review the translation and issue a certificate. You only pay the difference.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sf4" aria-expanded="false">Can you translate into several languages at once?</button></h3>
            <div id="sf4" class="accordion-collapse collapse" data-bs-parent="#stdFaq"><div class="accordion-body">Yes. Choose each target language at checkout. Each language is priced separately and translated in parallel, so delivery time stays the same.</div></div>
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
          <h2>Send your file, get it back in your format</h2>
          <p>{{ $prices['standard'] }} per word, native translators, unlimited revisions.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="cta-btns">
            <a href="{{ route('order') }}?service=standard" class="btn btn-white btn-lg">Start your order</a>
            <a href="{{ url('/certified') }}" class="btn btn-outline-white btn-lg">Need certified?</a>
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
