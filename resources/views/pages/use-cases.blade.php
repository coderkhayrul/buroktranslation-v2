@extends('layouts.frontend')

@section('body_class', 'page-solutions')

@section('content')
<section class="sol-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-9 col-xl-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><span>Solutions</span></li>
            <li class="breadcrumb-item active" aria-current="page">By use case</li>
          </ol>
        </nav>
        <h1 class="page-title">Translations for wherever life is taking you</h1>
        <p class="page-lead mx-auto">Tell us what the translation is for and we'll format it the way that office expects, so it's accepted the first time.</p>
        <div class="sol-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="useSearch" placeholder="Search, e.g. green card or university" aria-label="Search, e.g. green card or university" autocomplete="off">
          <button type="button" class="sol-search-clear" aria-label="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
        </div>
        <ul class="sol-stats list-unstyled"><li><strong>{{ $useCases->count() }}</strong><span>common use cases</span></li><li><strong>96</strong><span>countries served</span></li>@if ($rating['count'] > 0)<li><strong>{{ number_format($rating['average'], 1) }}</strong><span>average rating</span></li>@endif</ul>
      </div>
    </div>
  </div>
</section>
<div class="container"><nav class="legal-tabs sol-switch" aria-label="Solutions"><a href="{{ url('/languages') }}" class="legal-tab"><i class="fa-solid fa-language"></i>By language</a><a href="{{ url('/documents') }}" class="legal-tab"><i class="fa-solid fa-file-lines"></i>By document</a><a href="{{ url('/use-cases') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-route"></i>By use case</a><a href="{{ url('/industries') }}" class="legal-tab"><i class="fa-solid fa-industry"></i>By industry</a></nav></div>

<section class="section use-dir-section">
  <div class="container">
    <div class="rv-filters" role="group" aria-label="Filter by topic"><button type="button" class="rv-filter active" data-ucat="all">All</button>@foreach ($topics as $key => $label)<button type="button" class="rv-filter" data-ucat="{{ $key }}">{{ $label }}</button>@endforeach</div>
    <p class="rv-count-line" id="useCount" role="status"></p>
    <div class="use-grid" id="useGrid">
      @foreach ($useCases as $case)
      <article class="use-card" id="{{ $case['slug'] }}" data-ucat="{{ $case['topic_key'] }}" data-search="{{ Str::lower($case['title'].' '.$case['summary'].' '.implode(' ', $case['documents'])) }}">
        <div class="use-card-top"><span class="use-icon"><i class="fa-solid {{ $case['icon'] }}"></i></span><span class="use-tag">{{ $case['topic'] }}</span></div>
        <h3>{{ $case['title'] }}</h3>
        <p>{{ $case['summary'] }}</p>
        @if ($case['documents'] !== [])
        <div class="use-docs"><small>Documents often needed</small><ul class="list-unstyled">@foreach ($case['documents'] as $document)<li>{{ $document }}</li>@endforeach</ul></div>
        @endif
        <a href="{{ $case['order_url'] }}" class="use-link">Start this order<i class="fa-solid fa-arrow-right"></i></a>
      </article>
      @endforeach
    </div>
    <div class="rv-empty" id="useNone">
      <i class="fa-solid fa-route"></i>
      <p>Not sure what you need? Tell us where you're submitting and we'll tell you exactly which documents to translate.</p>
      <a href="{{ url('/contact') }}" class="btn btn-outline-ink">Ask our team</a>
    </div>
  </div>
</section>

<section class="section deep-section bg-mint">
  <div class="container">
    <div class="section-head text-center"><h2>The three we're asked about most</h2></div>
    <div class="row g-4 g-lg-5 align-items-center deep-row">
      <div class="col-lg-6 "><div class="deep-img"><img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?w=900&h=640&fit=crop" alt="Airplane wing above the clouds" loading="lazy"></div></div>
      <div class="col-lg-6 ">
        <h3>Immigration and USCIS</h3><p>USCIS needs a complete English translation with a signed certificate from the translator. We include it with every certified order, formatted the way officers expect.</p>
        <ul class="check-list list-unstyled"><li><i class="fa-solid fa-check"></i>Certificate of accuracy included</li><li><i class="fa-solid fa-check"></i>Names matched to your passport</li><li><i class="fa-solid fa-check"></i>Acceptance guaranteed, or your money back</li></ul>
        <a href="{{ route('blog.index') }}" class="btn btn-brand">Read the USCIS checklist</a>
      </div>
    </div>
    <div class="row g-4 g-lg-5 align-items-center deep-row">
      <div class="col-lg-6 order-lg-2"><div class="deep-img"><img src="https://images.unsplash.com/photo-1523050854058-8df90110c9f1?w=900&h=640&fit=crop" alt="Graduation caps in the air" loading="lazy"></div></div>
      <div class="col-lg-6 order-lg-1">
        <h3>University and credential evaluation</h3><p>Admissions offices and evaluators like WES compare every course title and grade with your original. We keep grading scales and table layouts exactly as issued.</p>
        <ul class="check-list list-unstyled"><li><i class="fa-solid fa-check"></i>Course titles translated consistently</li><li><i class="fa-solid fa-check"></i>Grading scales kept intact</li><li><i class="fa-solid fa-check"></i>Sealed paper copies on request</li></ul>
        <a href="{{ route('order') }}?service=certified&amp;purpose=academic" class="btn btn-brand">Translate my transcripts</a>
      </div>
    </div>
    <div class="row g-4 g-lg-5 align-items-center deep-row">
      <div class="col-lg-6 "><div class="deep-img"><img src="https://images.unsplash.com/photo-1589829545856-d10d557cf95f?w=900&h=640&fit=crop" alt="Scales of justice and law books" loading="lazy"></div></div>
      <div class="col-lg-6 ">
        <h3>Courts and legal matters</h3><p>Legal translators with courtroom experience handle judgments, affidavits and evidence under strict confidentiality, with notarization when the court asks for it.</p>
        <ul class="check-list list-unstyled"><li><i class="fa-solid fa-check"></i>Signed NDA before you upload</li><li><i class="fa-solid fa-check"></i>Notarized affidavits of accuracy</li><li><i class="fa-solid fa-check"></i>Apostille for foreign courts</li></ul>
        <a href="{{ route('order') }}?service=certified&amp;purpose=legal" class="btn btn-brand">Translate legal documents</a>
      </div>
    </div>
  </div>
</section>

@feature('business_accounts') {{-- switched off: config/features.php --}}
<section class="section who-section">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5"><div class="section-head text-start mb-0"><h2>Translating for clients?</h2><p>Law firms, universities and relocation agencies use Burok business accounts for one monthly invoice and a dedicated project manager.</p><a href="{{ url('/contact') }}?topic=business" class="btn btn-brand mt-2">Talk to our business team</a></div></div>
      <div class="col-lg-7">
        <div class="who-grid">
          <div class="who"><i class="fa-solid fa-scale-balanced"></i><strong>Law firms</strong></div>
          <div class="who"><i class="fa-solid fa-building-columns"></i><strong>Universities</strong></div>
          <div class="who"><i class="fa-solid fa-plane-departure"></i><strong>Relocation agencies</strong></div>
          <div class="who"><i class="fa-solid fa-hospital"></i><strong>Hospitals</strong></div>
          <div class="who"><i class="fa-solid fa-users"></i><strong>HR teams</strong></div>
          <div class="who"><i class="fa-solid fa-landmark"></i><strong>Banks</strong></div>
        </div>
      </div>
    </div>
  </div>
</section>
@endfeature

<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8"><h2>Tell us where it's going, we'll handle the rest</h2><p>Certified translations formatted for the office you're submitting to.</p></div>
        <div class="col-lg-4 text-lg-end"><div class="cta-btns">
          <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
          <a href="{{ url('/contact') }}" class="btn btn-outline-white btn-lg">Ask a question</a>
        </div></div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/solutions.js') }}"></script>
@endpush
