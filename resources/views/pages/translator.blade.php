@extends('layouts.frontend')

@section('title', 'Become a Translator | Burok Translation')
@section('meta_description', 'Join 1,200 certified linguists at Burok Translation. Work from home, choose your hours and get paid every two weeks. Apply in 15 minutes.')
@section('body_class', 'page-translator')

@section('content')
<!-- =========================================================
     HERO
========================================================== -->
<section class="tr-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="row align-items-center g-4 g-lg-5">
      <div class="col-lg-6">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Become a translator</li>
          </ol>
        </nav>
        <h1 class="page-title">Translate the documents that change people's lives</h1>
        <p class="page-lead">Join 1,200 certified linguists who work from home on birth certificates, diplomas and court papers. Choose your hours, get steady work and get paid every two weeks.</p>
        <div class="about-hero-cta">
          <a href="#apply" class="btn btn-brand btn-lg">Apply now</a>
          <a href="#process" class="btn btn-outline-ink btn-lg">How hiring works</a>
        </div>
        <ul class="tr-hero-facts list-unstyled">
          <li><strong>15 min</strong><span>to apply</span></li>
          <li><strong>7 days</strong><span>average decision</span></li>
          <li><strong>96</strong><span>countries</span></li>
        </ul>
      </div>
      <div class="col-lg-6">
        <div class="tr-visual">
          <img src="https://images.unsplash.com/photo-1551836022-d5d88e9218df?w=900&h=1000&fit=crop" alt="A translator working at her laptop at home">
          <div class="tr-float tr-float-pay">
            <span class="tr-float-icon"><i class="fa-solid fa-wallet"></i></span>
            <div><small>Paid this month</small><strong>$2,840.00</strong></div>
          </div>
          <div class="tr-float tr-float-job">
            <span class="tr-float-icon"><i class="fa-solid fa-file-circle-check"></i></span>
            <div><small>New job, Spanish to English</small><strong>Birth certificate, 2 pages</strong></div>
            <span class="tr-accept">Accept</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     BENEFITS
========================================================== -->
<section class="section tr-benefits">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>Why linguists stay with Burok</h2>
          <p>Our average translator has worked with us for more than four years.</p>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-house-laptop"></i></div><h3>Work from anywhere</h3><p>All you need is a laptop and a stable connection. Our online workspace does the rest.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-calendar-check"></i></div><h3>Choose your hours</h3><p>Set your weekly availability and accept only the jobs that fit your day.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-layer-group"></i></div><h3>Steady flow of work</h3><p>More than 600 new orders a day, matched to your languages and specialties.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-money-bill-wave"></i></div><h3>Paid every two weeks</h3><p>Bank transfer, PayPal or Wise, in your currency. No invoices to chase.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-people-group"></i></div><h3>A team behind you</h3><p>Project managers, glossaries and a second reviewer on every certified order.</p></div></div>
      <div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-chart-line"></i></div><h3>Grow your rate</h3><p>Higher rates and priority jobs as your quality score and experience grow.</p></div></div>
    </div>
  </div>
</section>

<!-- =========================================================
     RATES
========================================================== -->
<section class="section tr-rates bg-ink">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>Clear rates, published up front</h2>
          <p>Your rate depends on your language pair and quality score. Every job shows its pay before you accept it.</p>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="rate-list">
          <div class="rate-row"><span class="rate-icon"><i class="fa-solid fa-stamp"></i></span><div><strong>Certified translation</strong><small>Per page, up to 250 words</small></div><span class="rate-price">$12 to $15</span></div>
          <div class="rate-row"><span class="rate-icon"><i class="fa-solid fa-file-pen"></i></span><div><strong>Standard translation</strong><small>Per source word</small></div><span class="rate-price">$0.04 to $0.06</span></div>
          <div class="rate-row"><span class="rate-icon"><i class="fa-solid fa-magnifying-glass"></i></span><div><strong>Second-linguist review</strong><small>Per page reviewed</small></div><span class="rate-price">$4 to $6</span></div>
          <div class="rate-row"><span class="rate-icon"><i class="fa-solid fa-bolt"></i></span><div><strong>Rush bonus</strong><small>On 12-hour orders</small></div><span class="rate-price">+30%</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     LANGUAGES IN DEMAND + REQUIREMENTS
========================================================== -->
<section class="section tr-req">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-6">
        <div class="req-card">
          <h2>Languages we need most</h2>
          <p>We hire in all 70+ languages. These pairs have the most open work right now.</p>
          <div class="demand-chips">
            <span class="hot">Spanish</span><span class="hot">Arabic</span><span class="hot">Ukrainian</span><span>Bengali</span><span>Farsi</span><span>Portuguese</span><span>Chinese</span><span>Haitian Creole</span><span>Vietnamese</span><span>Urdu</span><span>Russian</span><span>Turkish</span>
          </div>
          <p class="demand-note"><span class="hot-dot"></span>Highest demand, into English</p>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="req-card">
          <h2>What you need</h2>
          <ul class="check-list list-unstyled">
            <li><i class="fa-solid fa-check"></i>Native fluency in your target language</li>
            <li><i class="fa-solid fa-check"></i>At least 3 years of professional translation</li>
            <li><i class="fa-solid fa-check"></i>A translation degree or certification (ATA, CIOL, NAATI or similar)</li>
            <li><i class="fa-solid fa-check"></i>Experience with official, legal or medical documents</li>
            <li><i class="fa-solid fa-check"></i>A computer, reliable internet and a CAT tool or Word</li>
          </ul>
          <p class="req-note"><i class="fa-solid fa-circle-info"></i>No certification yet? Apply anyway. Strong test results can stand in for it on standard work.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     PROCESS
========================================================== -->
<section class="section tr-process bg-mint" id="process">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>From application to first job in about two weeks</h2>
        </div>
      </div>
    </div>
    <ol class="process-track list-unstyled">
      <li><span class="pt-num">1</span><h3>Apply</h3><p>Fill in the form below and upload your CV.</p><small>15 minutes</small></li>
      <li><span class="pt-num">2</span><h3>Take the test</h3><p>Translate two short official documents in your pair.</p><small>Within 3 days</small></li>
      <li><span class="pt-num">3</span><h3>Video call</h3><p>A 20-minute chat with our linguist team.</p><small>Day 5 to 7</small></li>
      <li><span class="pt-num">4</span><h3>Onboarding</h3><p>Sign the agreement and learn our workspace.</p><small>1 hour</small></li>
      <li><span class="pt-num">5</span><h3>First job</h3><p>Start with reviewed orders while you build your score.</p><small>Week 2</small></li>
    </ol>
  </div>
</section>

<!-- =========================================================
     TRANSLATOR STORIES
========================================================== -->
<section class="section tr-stories">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-7 text-center">
        <div class="section-head">
          <h2>From our translators</h2>
        </div>
      </div>
    </div>
    <div class="row g-3 g-lg-4">
      <div class="col-md-4">
        <figure class="story-card">
          <blockquote>"I choose my hours around my kids' school day, and there's always work in my pair. The second reviewer has made me a better translator."</blockquote>
          <figcaption><img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=100&h=100&fit=crop" alt="Camila R."><span><strong>Camila R.</strong><small>Spanish to English, 5 years</small></span></figcaption>
        </figure>
      </div>
      <div class="col-md-4">
        <figure class="story-card">
          <blockquote>"Payments arrive every second Friday, exactly as promised. After freelancing for agencies that paid in 90 days, that matters a lot."</blockquote>
          <figcaption><img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?w=100&h=100&fit=crop" alt="Imran K."><span><strong>Imran K.</strong><small>Bengali to English, 3 years</small></span></figcaption>
        </figure>
      </div>
      <div class="col-md-4">
        <figure class="story-card">
          <blockquote>"The jobs are meaningful. When a customer writes that their family visa was approved, you know your work helped."</blockquote>
          <figcaption><img src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?w=100&h=100&fit=crop" alt="Olena P."><span><strong>Olena P.</strong><small>Ukrainian to English, 2 years</small></span></figcaption>
        </figure>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     APPLICATION FORM
========================================================== -->
<section class="section tr-apply bg-mint" id="apply">
  <div class="container">
    <div class="row g-4 g-xl-5">
      <div class="col-lg-4">
        <div class="apply-aside">
          <div class="section-head text-start mb-4">
            <h2>Apply to join</h2>
            <p>It takes about 15 minutes. We reply to every application within 7 days.</p>
          </div>
          <ul class="apply-points list-unstyled">
            <li><i class="fa-solid fa-lock"></i>Your CV is only seen by our hiring team.</li>
            <li><i class="fa-solid fa-envelope"></i>Questions? <a href="mailto:linguists@buroktranslation.com">linguists@buroktranslation.com</a></li>
          </ul>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="contact-card apply-card">
          <form id="applyForm" method="POST" action="{{ route('translator.apply') }}" enctype="multipart/form-data" novalidate>
            @csrf

            <fieldset class="apply-section">
              <legend><span>1</span>About you</legend>
              <div class="row g-3">
                <div class="col-md-6 field">
                  <label class="form-label" for="aName">Full name</label>
                  <input type="text" class="form-control" id="aName" name="full_name" maxlength="120" autocomplete="name" required>
                  <div class="field-error">Enter your full name.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="aEmail">Email</label>
                  <input type="email" class="form-control" id="aEmail" name="email" maxlength="255" autocomplete="email" inputmode="email" required>
                  <div class="field-error">Enter a valid email, like name@example.com.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="aPhone">Phone or WhatsApp <span class="optional">optional</span></label>
                  <input type="tel" class="form-control" id="aPhone" name="phone" maxlength="30" autocomplete="tel" inputmode="tel">
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="aCountry">Country you live in</label>
                  <select class="form-select" id="aCountry" name="country" required>
                    <option value="">Choose a country</option>
                    @foreach ($countries as $country)<option>{{ $country }}</option>@endforeach
                  </select>
                  <div class="field-error">Choose your country.</div>
                </div>
              </div>
            </fieldset>

            <fieldset class="apply-section">
              <legend><span>2</span>Your language pairs</legend>
              <div id="pairList"></div>
              <button type="button" class="btn-add" id="addPair"><i class="fa-solid fa-plus"></i>Add another pair</button>
              <div class="field-error" id="pairError">Add at least one complete language pair with two different languages.</div>
            </fieldset>

            <fieldset class="apply-section">
              <legend><span>3</span>Experience</legend>
              <div class="row g-3">
                <div class="col-md-6 field">
                  <label class="form-label" for="aYears">Years of professional translation</label>
                  <select class="form-select" id="aYears" name="experience" required>
                    <option value="">Choose</option>
                    @foreach ($experience as $level)<option value="{{ $level->value }}">{{ $level->label() }}</option>@endforeach
                  </select>
                  <div class="field-error">Choose your experience.</div>
                </div>
                <div class="col-md-6 field">
                  <label class="form-label" for="aHours">Hours a week you can work</label>
                  <div class="hours-range">
                    <input type="range" class="est-range" id="aHours" name="weekly_hours" min="5" max="40" step="5" value="20">
                    <output id="aHoursOut" for="aHours">20 h</output>
                  </div>
                </div>
                <div class="col-12 field">
                  <span class="form-label d-block">Specialties <span class="optional">choose all that apply</span></span>
                  <div class="est-checks" id="specialties">
                    <input type="checkbox" class="btn-check" id="spImm" name="specializations[]" value="immigration"><label class="est-chip" for="spImm">Immigration</label>
                    <input type="checkbox" class="btn-check" id="spLegal" name="specializations[]" value="legal"><label class="est-chip" for="spLegal">Legal</label>
                    <input type="checkbox" class="btn-check" id="spMed" name="specializations[]" value="medical"><label class="est-chip" for="spMed">Medical</label>
                    <input type="checkbox" class="btn-check" id="spAcad" name="specializations[]" value="academic"><label class="est-chip" for="spAcad">Academic</label>
                    <input type="checkbox" class="btn-check" id="spFin" name="specializations[]" value="financial"><label class="est-chip" for="spFin">Financial</label>
                    <input type="checkbox" class="btn-check" id="spTech" name="specializations[]" value="technical"><label class="est-chip" for="spTech">Technical</label>
                  </div>
                </div>
                <div class="col-12 field">
                  <label class="form-label" for="aCert">Certifications <span class="optional">optional</span></label>
                  <input type="text" class="form-control" id="aCert" name="certifications" maxlength="255" placeholder="e.g. ATA certified, Spanish into English, 2019">
                </div>
              </div>
            </fieldset>

            <fieldset class="apply-section">
              <legend><span>4</span>CV and a short note</legend>
              <div class="row g-3">
                <div class="col-12 field">
                  <label class="attach" for="aCv">
                    <input type="file" id="aCv" name="cv" class="visually-hidden" accept=".pdf,.doc,.docx">
                    <i class="fa-solid fa-file-arrow-up"></i>
                    <span id="cvText">Upload your CV <small>PDF or Word, up to 10 MB</small></span>
                    <button type="button" class="attach-clear" id="cvClear" aria-label="Remove CV" hidden><i class="fa-solid fa-xmark"></i></button>
                  </label>
                  <div class="field-error" id="cvError">Upload your CV as a PDF or Word file.</div>
                </div>
                <div class="col-12 field">
                  <label class="form-label" for="aLink">LinkedIn or portfolio <span class="optional">optional</span></label>
                  <div class="input-icon">
                    <i class="fa-solid fa-link"></i>
                    <input type="url" class="form-control" id="aLink" name="portfolio_url" maxlength="255" inputmode="url" placeholder="https://">
                  </div>
                  <div class="field-error">Enter a full link starting with https://</div>
                </div>
                <div class="col-12 field">
                  <label class="form-label" for="aNote">Why Burok? <span class="optional">optional</span></label>
                  <textarea class="form-control" id="aNote" name="note" maxlength="2000" rows="3" placeholder="A few lines about your experience with official documents."></textarea>
                </div>
              </div>
            </fieldset>

            <div class="form-check remember mb-0">
              <input class="form-check-input" type="checkbox" id="aConsent" name="consent" value="1">
              <label class="form-check-label" for="aConsent">I agree that Burok can keep my application for 12 months and contact me about work.</label>
              <div class="field-error">Please agree so we can review your application.</div>
            </div>

            <div class="contact-submit">
              <p><i class="fa-regular fa-clock"></i>We reply within 7 days.</p>
              <button type="submit" class="btn btn-brand btn-lg" id="applyBtn"><i class="fa-regular fa-paper-plane"></i>Submit application</button>
            </div>
          </form>

          <div class="verify-panel" id="applyDone" hidden>
            <div class="auth-modal-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2>Application received</h2>
            <p>Thanks, <strong id="applyName"></strong>. Your reference is <strong id="applyRef"></strong>. Your translation test will arrive at <strong id="applyEmail"></strong> within 3 days.</p>
            <div class="verify-actions">
              <a href="{{ route('home') }}" class="btn btn-outline-ink w-100">Back to home</a>
            </div>
          </div>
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
          <h2>Questions from translators</h2>
          <p>Something else? Email <a href="mailto:linguists@buroktranslation.com">linguists@buroktranslation.com</a>.</p>
        </div>
      </div>
      <div class="col-lg-8">
        <div class="accordion faq-accordion" id="trFaq">
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#tf1" aria-expanded="true">Is this a full-time job?</button></h3>
            <div id="tf1" class="accordion-collapse collapse show" data-bs-parent="#trFaq"><div class="accordion-body">No. You work as an independent contractor and choose how many hours you want. Some linguists work 5 hours a week, others 40.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tf2" aria-expanded="false">How long does the test take?</button></h3>
            <div id="tf2" class="accordion-collapse collapse" data-bs-parent="#trFaq"><div class="accordion-body">About 90 minutes. You have 3 days to send it back, so you can pick a time that suits you. The test is unpaid and is the only unpaid work we ask for.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tf3" aria-expanded="false">How and when am I paid?</button></h3>
            <div id="tf3" class="accordion-collapse collapse" data-bs-parent="#trFaq"><div class="accordion-body">Every second Friday, for all jobs approved in the previous two weeks. Choose bank transfer, PayPal or Wise in your own currency.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tf4" aria-expanded="false">Do I need special software?</button></h3>
            <div id="tf4" class="accordion-collapse collapse" data-bs-parent="#trFaq"><div class="accordion-body">No. Our online workspace has a built-in editor, glossaries and quality checks. You can also work in your own CAT tool and upload the result.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tf5" aria-expanded="false">Can I apply if I'm not certified?</button></h3>
            <div id="tf5" class="accordion-collapse collapse" data-bs-parent="#trFaq"><div class="accordion-body">Yes. Without a certification you can still work on standard translations. Certified orders need a recognised certification or a translation degree.</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('modals')
<!-- Mobile: apply bar (hidden once the form is on screen) -->
<div class="apply-bar d-md-none" id="applyBar">
  <div><strong>Earn from home</strong><small>Apply in 15 minutes</small></div>
  <a href="#apply" class="btn btn-brand">Apply now</a>
</div>

<template id="pairTpl">
  <div class="pair-row">
    <div class="field">
      <label class="form-label">From</label>
      <select class="form-select pair-from">
        <option value="">Language</option>
        @foreach ($languages as $language)<option value="{{ $language->id }}">{{ $language->name_en }}</option>@endforeach
      </select>
    </div>
    <i class="fa-solid fa-arrow-right pair-arrow" aria-hidden="true"></i>
    <div class="field">
      <label class="form-label">Into</label>
      <select class="form-select pair-to">
        <option value="">Language</option>
        @foreach ($languages as $language)<option value="{{ $language->id }}" @selected($language->code === 'en')>{{ $language->name_en }}</option>@endforeach
      </select>
    </div>
    <button type="button" class="pair-remove" aria-label="Remove this language pair"><i class="fa-solid fa-trash-can"></i></button>
  </div>
</template>
@endpush

@push('scripts')
<script src="{{ asset('frontend/js/translator.js') }}"></script>
@endpush
