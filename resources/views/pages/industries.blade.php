@extends('layouts.frontend')

@section('body_class', 'page-solutions page-industries')

@section('content')
<section class="sol-hero ind-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-9 col-xl-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><span>Solutions</span></li>
            <li class="breadcrumb-item active" aria-current="page">By industry</li>
          </ol>
        </nav>
        <h1 class="page-title">Translation built around how your industry works</h1>
        <p class="page-lead mx-auto">Specialist linguists, shared glossaries and the security your sector needs, with one team that knows your documents.</p>
        <div class="about-hero-cta justify-content-center">
          <a href="{{ url('/contact') }}?topic=business" class="btn btn-brand btn-lg">Talk to sales</a>
          <a href="#industries" class="btn btn-outline-ink btn-lg">Find your industry</a>
        </div>
        <ul class="sol-stats list-unstyled"><li><strong>{{ $industries->count() }}</strong><span>industries</span></li><li><strong>600+</strong><span>business clients</span></li><li><strong>$17</strong><span>per page at volume</span></li></ul>
      </div>
    </div>
  </div>
</section>
<div class="container"><nav class="legal-tabs sol-switch" aria-label="Solutions"><a href="{{ url('/languages') }}" class="legal-tab"><i class="fa-solid fa-language"></i>By language</a><a href="{{ url('/documents') }}" class="legal-tab"><i class="fa-solid fa-file-lines"></i>By document</a><a href="{{ url('/use-cases') }}" class="legal-tab"><i class="fa-solid fa-route"></i>By use case</a><a href="{{ url('/industries') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-industry"></i>By industry</a></nav></div>

@if ($industries->isNotEmpty())
<section class="section ind-section" id="industries">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-3">
        <div class="ind-nav" role="tablist" aria-label="Industries" aria-orientation="vertical">
          @foreach ($industries as $industry)
          <button class="ind-tab{{ $loop->first ? ' active' : '' }}" id="tab-{{ $industry['slug'] }}" data-bs-toggle="pill" data-bs-target="#pane-{{ $industry['slug'] }}" type="button" role="tab" aria-controls="pane-{{ $industry['slug'] }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-ind="{{ $industry['slug'] }}"><i class="fa-solid {{ $industry['icon'] }}"></i><span>{{ $industry['label'] }}</span></button>
          @endforeach
        </div>
      </div>
      <div class="col-lg-9">
        <div class="tab-content">
          @foreach ($industries as $industry)
          <div class="tab-pane fade{{ $loop->first ? ' show active' : '' }}" id="pane-{{ $industry['slug'] }}" role="tabpanel" aria-labelledby="tab-{{ $industry['slug'] }}" tabindex="0">
            <div class="ind-pane">
              <div class="ind-media">
                @if ($industry['image'])<img src="{{ $industry['image'] }}" alt="" loading="lazy">@endif
                @if ($industry['stat'])<div class="ind-stat"><strong>{{ $industry['stat']['value'] }}</strong><span>{{ $industry['stat']['label'] }}</span></div>@endif
              </div>
              <div class="ind-body">
                <span class="post-cat-inline"><i class="fa-solid {{ $industry['icon'] }}"></i> {{ $industry['label'] }}</span>
                <h3>{{ $industry['heading'] }}</h3>
                <p>{{ $industry['summary'] }}</p>
                <div class="ind-cols">
                  @if ($industry['documents'] !== [])
                  <div>
                    <h4>What we translate</h4>
                    <ul class="ind-docs list-unstyled">@foreach ($industry['documents'] as $document)<li>{{ $document }}</li>@endforeach</ul>
                  </div>
                  @endif
                  @if ($industry['why'] !== [])
                  <div>
                    <h4>Why teams choose us</h4>
                    <ul class="ind-why list-unstyled">@foreach ($industry['why'] as $reason)<li><span><i class="fa-solid {{ $reason['icon'] ?? 'fa-check' }}"></i></span><div><strong>{{ $reason['title'] ?: $reason['text'] }}</strong>@if ($reason['title'] !== '' && $reason['text'] !== $reason['title'])<small>{{ $reason['text'] }}</small>@endif</div></li>@endforeach</ul>
                  </div>
                  @endif
                </div>
                <div class="ind-actions">
                  <a href="{{ url('/contact') }}?topic=business" class="btn btn-brand">{{ $industry['team'] }}</a>
                  <a href="{{ route('order') }}" class="btn btn-outline-ink">Start a single order</a>
                </div>
              </div>
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</section>
@endif

@feature('business_accounts') {{-- switched off: config/features.php --}}
<section class="section bg-mint ind-features">
  <div class="container">
    <div class="row justify-content-center"><div class="col-lg-7 text-center"><div class="section-head"><h2>Included with every business account</h2><p>Whatever your industry, these come as standard.</p></div></div></div>
    <div class="row g-3 g-lg-4"><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-user-tie"></i></div><h3>Dedicated project manager</h3><p>One person who knows your account, your deadlines and your terminology.</p></div></div><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-book"></i></div><h3>Glossaries and translation memory</h3><p>Approved terms reused on every order, and lower rates on repeated text.</p></div></div><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-code"></i></div><h3>API and integrations</h3><p>Send files from your own system or from shared folders.</p></div></div><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-chart-line"></i></div><h3>Volume pricing</h3><p>Certified pages from $17 as your monthly volume grows.</p></div></div><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div><h3>One monthly invoice</h3><p>Net-30 terms, cost centers and purchase order numbers.</p></div></div><div class="col-sm-6 col-lg-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-users"></i></div><h3>Team accounts</h3><p>Unlimited users, shared order history and role-based access.</p></div></div></div>
  </div>
</section>
@endfeature

<section class="section ind-flow">
  <div class="container">
    <div class="row justify-content-center"><div class="col-lg-7 text-center"><div class="section-head"><h2>How we start working with your team</h2></div></div></div>
    <ol class="process-track list-unstyled ind-track">
      <li><span class="pt-num">1</span><h3>Discovery call</h3><p>We learn your documents, volumes and deadlines.</p><small>30 minutes</small></li>
      <li><span class="pt-num">2</span><h3>Glossary setup</h3><p>Your approved terms and style rules, agreed up front.</p><small>Week 1</small></li>
      <li><span class="pt-num">3</span><h3>Pilot project</h3><p>A first batch so you can check quality and speed.</p><small>Week 1 to 2</small></li>
      <li><span class="pt-num">4</span><h3>Ongoing work</h3><p>Orders by upload, email or API, billed monthly.</p><small>From week 2</small></li>
    </ol>
  </div>
</section>

<section class="section case-section bg-ink">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-6">
        <span class="case-label">Customer story</span>
        <h2 class="case-title">How a 40-lawyer immigration firm cut translation turnaround from 5 days to 1</h2>
        <p class="case-text">Before Burok, the firm worked with four freelance translators and tracked every file by email. Today, paralegals upload documents straight from each case, and certified translations come back the next day, grouped by client.</p>
        <figure class="case-quote">
          <blockquote>"We stopped chasing translations. They just arrive, correctly formatted, every time."</blockquote>
          <figcaption>Managing partner, immigration law firm</figcaption>
        </figure>
      </div>
      <div class="col-lg-6">
        <div class="case-metrics">
          <div><strong>1 day</strong><span>average turnaround, down from 5</span></div>
          <div><strong>3,200</strong><span>pages translated a year</span></div>
          <div><strong>0</strong><span>rejected translations</span></div>
          <div><strong>1</strong><span>monthly invoice instead of dozens</span></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section trust-section">
  <div class="container">
    <div class="row justify-content-center"><div class="col-lg-7 text-center"><div class="section-head"><h2>Security your compliance team will approve</h2></div></div></div>
    <div class="row g-3 g-lg-4">
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-lock"></i><strong>Encryption</strong><small>TLS in transit, AES-256 at rest</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-file-signature"></i><strong>NDAs</strong><small>Signed by every linguist</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-user-shield"></i><strong>Access control</strong><small>Only your assigned team</small></div></div>
      <div class="col-6 col-lg-3"><div class="cred"><i class="fa-solid fa-trash-can"></i><strong>Data deletion</strong><small>On request, or after 90 days</small></div></div>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8"><h2>Let's talk about your documents</h2><p>A 30-minute call is enough to quote your volume and set up a pilot.</p></div>
        <div class="col-lg-4 text-lg-end"><div class="cta-btns">
          <a href="{{ url('/contact') }}?topic=business" class="btn btn-white btn-lg">Talk to sales</a>
          <a href="{{ url('/pricing') }}" class="btn btn-outline-white btn-lg">See pricing</a>
        </div></div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/solutions.js') }}"></script>
@endpush
