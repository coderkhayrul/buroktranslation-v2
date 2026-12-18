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
        <li class="breadcrumb-item active" aria-current="page">Privacy policy</li>
      </ol>
    </nav>
    <h1 class="page-title">Privacy policy</h1>
    @if ($legal && $legal['lead'])
    <p class="page-lead">{{ $legal['lead'] }}</p>
    @else
    <p class="page-lead">Your documents often contain the most personal information you have. This policy explains what we collect, why, who can see it and how to delete it.</p>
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
          <a href="{{ url('/refund-policy') }}" class="legal-tab"><i class="fa-solid fa-rotate-left"></i>Refund policy</a>
          <a href="{{ url('/privacy-policy') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-user-shield"></i>Privacy policy</a>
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
              <li><a href="{{ url('/refund-policy') }}"><i class="fa-solid fa-rotate-left"></i>Refund policy</a></li>
              <li><a href="{{ url('/privacy-policy') }}" class="active" aria-current="page"><i class="fa-solid fa-user-shield"></i>Privacy policy</a></li>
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
              <li><i class="fa-solid fa-check"></i><span>We only collect what we need to translate and deliver your documents.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Your files are encrypted, and only the linguists on your order can open them.</span></li>
              <li><i class="fa-solid fa-check"></i><span>We never sell your personal information or use your documents to train AI.</span></li>
              <li><i class="fa-solid fa-check"></i><span>Documents are deleted 90 days after delivery, or sooner if you ask.</span></li>
              <li><i class="fa-solid fa-check"></i><span>You can see, correct, export or delete your data at any time.</span></li>
            </ul>
            <p class="summary-note">This summary is for convenience. The full policy below is what applies.</p>
          </div>

          <section class="legal-sec" id="who-we-are">
            <h2><span class="sec-num">1.</span>Who we are<a href="#who-we-are" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Burok Translation ("Burok", "we", "us") provides document translation services through this website. We are the controller of the personal information described in this policy.</p>
          </section>

          <section class="legal-sec" id="what-we-collect">
            <h2><span class="sec-num">2.</span>Information we collect<a href="#what-we-collect" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <div class="table-wrap">
              <table class="article-table">
                <thead><tr><th scope="col">Type</th><th scope="col">Examples</th><th scope="col">Where it comes from</th></tr></thead>
                <tbody>
                <tr><td>Account and contact</td><td>Name, email, phone, company</td><td>You</td></tr>
                <tr><td>Order details</td><td>Languages, service, delivery address</td><td>You</td></tr>
                <tr><td>Your documents</td><td>The files you upload and their translations</td><td>You</td></tr>
                <tr><td>Payment</td><td>Payment status and the last 4 digits of a card</td><td>Our payment provider</td></tr>
                <tr><td>Usage</td><td>Pages visited, device and browser type, IP address</td><td>Cookies and server logs</td></tr>
                </tbody>
              </table>
            </div>
            <div class="callout"><i class="fa-solid fa-credit-card"></i><div><strong>We don't store full card numbers</strong><p>Card payments are handled by our payment provider. Your full card details never reach our servers.</p></div></div>
          </section>

          <section class="legal-sec" id="how-we-use">
            <h2><span class="sec-num">3.</span>How we use your information<a href="#how-we-use" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <ul>
              <li>To translate, certify, deliver and, where you ask, ship your documents.</li>
              <li>To contact you about your order, including questions about unclear text.</li>
              <li>To take payments, issue invoices and handle refunds.</li>
              <li>To keep our service secure and prevent fraud.</li>
              <li>To send occasional news and offers, only if you opt in. You can unsubscribe in one click.</li>
            </ul>
          </section>

          <section class="legal-sec" id="legal-bases">
            <h2><span class="sec-num">4.</span>Legal bases (EU and UK visitors)<a href="#legal-bases" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Where data protection laws such as the GDPR apply, we rely on: <strong>contract</strong> to provide the service you order, <strong>legal obligation</strong> for tax and accounting records, <strong>legitimate interests</strong> for security and service improvement, and <strong>consent</strong> for marketing emails and non-essential cookies.</p>
          </section>

          <section class="legal-sec" id="sharing">
            <h2><span class="sec-num">5.</span>Who we share it with<a href="#sharing" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We share information only with people and companies that help us deliver your order, and only what they need:</p>
            <ul>
              <li>Linguists assigned to your order, who sign confidentiality agreements.</li>
              <li>Notaries and couriers, when you order notarization or a printed copy.</li>
              <li>Service providers for hosting, payments and email, under data processing agreements.</li>
              <li>Authorities, only when the law requires it.</li>
            </ul>
            <div class="callout"><i class="fa-solid fa-ban"></i><div><strong>What we never do</strong><p>We never sell your personal information, and we never use your documents to train machine translation or AI models.</p></div></div>
          </section>

          <section class="legal-sec" id="retention">
            <h2><span class="sec-num">6.</span>How long we keep it<a href="#retention" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <div class="table-wrap">
              <table class="article-table">
                <thead><tr><th scope="col">Information</th><th scope="col">Kept for</th></tr></thead>
                <tbody>
                <tr><td>Uploaded documents and translations</td><td>90 days after delivery, then deleted</td></tr>
                <tr><td>Account details</td><td>Until you close your account</td></tr>
                <tr><td>Invoices and payment records</td><td>7 years, as tax law requires</td></tr>
                <tr><td>Support messages</td><td>2 years</td></tr>
                </tbody>
              </table>
            </div>
            <p>You can delete your documents from your account at any time, before the 90 days are up.</p>
          </section>

          <section class="legal-sec" id="security">
            <h2><span class="sec-num">7.</span>How we protect it<a href="#security" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <ul>
              <li>Files are encrypted in transit (TLS) and at rest (AES-256).</li>
              <li>Access is limited to the linguists and staff working on your order.</li>
              <li>Every linguist and employee signs a confidentiality agreement.</li>
              <li>We review access logs and test our systems regularly.</li>
            </ul>
          </section>

          <section class="legal-sec" id="your-rights">
            <h2><span class="sec-num">8.</span>Your rights<a href="#your-rights" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Depending on where you live, you have the right to:</p>
            <ul>
              <li>see the personal information we hold about you,</li>
              <li>correct anything that's wrong,</li>
              <li>delete your information,</li>
              <li>get a copy in a portable format,</li>
              <li>object to or restrict some uses, and withdraw consent at any time.</li>
            </ul>
            <p>California residents also have the right to know what we collect and to ask us not to sell or share it. We don't sell personal information.</p>
            <p>To use any of these rights, email us. We reply within 30 days. You can also complain to your local data protection authority.</p>
          </section>

          <section class="legal-sec" id="cookies">
            <h2><span class="sec-num">9.</span>Cookies<a href="#cookies" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>We use essential cookies to keep you logged in and remember your order. With your consent, we also use analytics cookies to understand how the site is used. You can change your choice at any time in your browser settings.</p>
          </section>

          <section class="legal-sec" id="transfers">
            <h2><span class="sec-num">10.</span>International transfers<a href="#transfers" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Our team and linguists work in several countries. When information leaves your country, we protect it with standard contractual clauses or equivalent safeguards.</p>
          </section>

          <section class="legal-sec" id="children">
            <h2><span class="sec-num">11.</span>Children<a href="#children" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>Our service is for adults. Parents and guardians may order translations of a child's documents, and we handle that information under this policy.</p>
          </section>

          <section class="legal-sec" id="changes">
            <h2><span class="sec-num">12.</span>Changes to this policy<a href="#changes" class="anchor-link" aria-label="Link to this section"><i class="fa-solid fa-link"></i></a></h2>
            <p>If we make important changes, we'll email account holders and update the date at the top of this page before they take effect.</p>
          </section>

          <div class="legal-contact">
            <span class="legal-contact-icon"><i class="fa-regular fa-envelope"></i></span>
            <div>
              <h2>Questions about this policy?</h2>
              <p>Email <a href="mailto:privacy@buroktranslation.com">privacy@buroktranslation.com</a> or <a href="{{ url('/contact') }}">contact our team</a>. We reply within 2 business days.</p>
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
