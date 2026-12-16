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
            <li class="breadcrumb-item active" aria-current="page">By language</li>
          </ol>
        </nav>
        @php($languageRound = max(10, intdiv($languages->count(), 10) * 10))
        <h1 class="page-title">Certified translation in more than {{ $languageRound }} languages</h1>
        <p class="page-lead mx-auto">Every language is translated by a native-speaking linguist and costs the same. Find yours below, then start your order in one tap.</p>
        <div class="sol-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="langSearch" placeholder="Search a language, e.g. Bengali or বাংলা" aria-label="Search a language, e.g. Bengali or বাংলা" autocomplete="off">
          <button type="button" class="sol-search-clear" aria-label="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
        </div>
        <ul class="sol-stats list-unstyled"><li><strong>{{ $languages->count() }}</strong><span>languages</span></li><li><strong>1,200</strong><span>native linguists</span></li><li><strong>{{ $prices['certified'] }}</strong><span>per page, any language</span></li></ul>
      </div>
    </div>
  </div>
</section>
<div class="container"><nav class="legal-tabs sol-switch" aria-label="Solutions"><a href="{{ url('/languages') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-language"></i>By language</a><a href="{{ url('/documents') }}" class="legal-tab"><i class="fa-solid fa-file-lines"></i>By document</a><a href="{{ url('/use-cases') }}" class="legal-tab"><i class="fa-solid fa-route"></i>By use case</a><a href="{{ url('/industries') }}" class="legal-tab"><i class="fa-solid fa-industry"></i>By industry</a></nav></div>

<section class="section lang-dir-section">
  <div class="container">
    <div class="dir-toolbar">
      <div class="rv-filters" role="group" aria-label="Filter by region"><button type="button" class="rv-filter active" data-region="all">All regions</button>@foreach ($regions as $key => $label)<button type="button" class="rv-filter" data-region="{{ $key }}">{{ $label }}</button>@endforeach</div>
      <div class="az-bar" role="group" aria-label="Jump to letter"><button type="button" class="az-btn" data-letter="A">A</button><button type="button" class="az-btn" data-letter="B">B</button><button type="button" class="az-btn" data-letter="C">C</button><button type="button" class="az-btn" data-letter="D">D</button><button type="button" class="az-btn" data-letter="E">E</button><button type="button" class="az-btn" data-letter="F">F</button><button type="button" class="az-btn" data-letter="G">G</button><button type="button" class="az-btn" data-letter="H">H</button><button type="button" class="az-btn" data-letter="I">I</button><button type="button" class="az-btn" data-letter="J">J</button><button type="button" class="az-btn" data-letter="K">K</button><button type="button" class="az-btn" data-letter="L">L</button><button type="button" class="az-btn" data-letter="M">M</button><button type="button" class="az-btn" data-letter="N">N</button><button type="button" class="az-btn" data-letter="P">P</button><button type="button" class="az-btn" data-letter="Q">Q</button><button type="button" class="az-btn" data-letter="R">R</button><button type="button" class="az-btn" data-letter="S">S</button><button type="button" class="az-btn" data-letter="T">T</button><button type="button" class="az-btn" data-letter="U">U</button><button type="button" class="az-btn" data-letter="V">V</button><button type="button" class="az-btn" data-letter="Y">Y</button><button type="button" class="az-btn" data-letter="Z">Z</button></div>
    </div>
    <p class="rv-count-line" id="langCount" role="status"></p>
    <ul class="lang-dir list-unstyled" id="langDir">
      @foreach ($languages as $language)
      <li class="lang-item" data-region="{{ $language['region'] }}" data-letter="{{ $language['letter'] }}" data-search="{{ $language['search'] }}">
        <a href="{{ $language['url'] }}">
          <span class="lang-native" lang="{{ $language['code'] }}">{{ $language['native'] }}</span>
          <span class="lang-en">{{ $language['name'] }}</span>
          <i class="fa-solid fa-arrow-right lang-go" aria-hidden="true"></i>
        </a>
      </li>
      @endforeach
    </ul>
    <div class="rv-empty" id="langNone">
      <i class="fa-solid fa-language"></i>
      <p>We didn't find that language in the list, but we probably still translate it.</p>
      <a href="{{ url('/contact') }}?topic=quote" class="btn btn-outline-ink">Ask about your language</a>
    </div>
  </div>
</section>

<section class="section pairs-section bg-mint">
  <div class="container">
    <div class="section-head text-start"><h2>Most ordered language pairs</h2><p>Tap a pair to start an order with the languages already chosen.</p></div>
    <div class="row g-3"><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Spanish&amp;to=English"><span class="pair-langs">Spanish<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Arabic&amp;to=English"><span class="pair-langs">Arabic<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Chinese&amp;to=English"><span class="pair-langs">Chinese<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Bengali&amp;to=English"><span class="pair-langs">Bengali<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Portuguese&amp;to=English"><span class="pair-langs">Portuguese<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=French&amp;to=English"><span class="pair-langs">French<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=English&amp;to=Spanish"><span class="pair-langs">English<i class="fa-solid fa-arrow-right"></i>Spanish</span><small><i class="fa-regular fa-clock"></i>24 hours</small></a></div><div class="col-6 col-md-4 col-lg-3"><a class="pair-card" href="{{ route('order') }}?from=Ukrainian&amp;to=English"><span class="pair-langs">Ukrainian<i class="fa-solid fa-arrow-right"></i>English</span><small><i class="fa-regular fa-clock"></i>24 to 36 hours</small></a></div></div>
  </div>
</section>

<section class="section lang-promise">
  <div class="container">
    <div class="row g-3 g-lg-4">
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-user-check"></i></div><h3>Native speakers only</h3><p>Every linguist translates into their own native language.</p></div></div>
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-tags"></i></div><h3>One price for every language</h3><p>Rare languages cost the same as common ones. No surcharges.</p></div></div>
      <div class="col-md-4"><div class="value-card"><div class="value-icon"><i class="fa-solid fa-spell-check"></i></div><h3>Names transliterated your way</h3><p>Tell us your passport spelling and we'll use it everywhere.</p></div></div>
    </div>
  </div>
</section>

<section class="section faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4"><div class="section-head text-start"><h2>Language questions</h2><p>Need a pair that isn't listed? <a href="{{ url('/contact') }}?topic=quote">Ask us</a>.</p></div></div>
      <div class="col-lg-8"><div class="accordion faq-accordion" id="langFaq">
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#langFaq0" aria-expanded="true">Do rare languages cost more?</button></h3>
            <div id="langFaq0" class="accordion-collapse collapse show" data-bs-parent="#langFaq"><div class="accordion-body">No. Every language is {{ $prices['certified'] }} per certified page or {{ $prices['standard'] }} per word for standard translation. Some rare pairs can take an extra day, and we tell you before you pay.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#langFaq1" aria-expanded="false">Can you translate between two languages that aren't English?</button></h3>
            <div id="langFaq1" class="accordion-collapse collapse" data-bs-parent="#langFaq"><div class="accordion-body">Yes. For example Arabic to French or Bengali to German. Most of these pairs are translated directly by a linguist who speaks both.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#langFaq2" aria-expanded="false">Do you handle dialects and regional spelling?</button></h3>
            <div id="langFaq2" class="accordion-collapse collapse" data-bs-parent="#langFaq"><div class="accordion-body">Yes. Tell us where the document is from and where it will be used, for example Brazilian or European Portuguese, and we match the regional conventions.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#langFaq3" aria-expanded="false">How do you spell names from non-Latin scripts?</button></h3>
            <div id="langFaq3" class="accordion-collapse collapse" data-bs-parent="#langFaq"><div class="accordion-body">We follow the spelling in your passport if you give it to us. Otherwise we use the standard transliteration for that language and you can ask for changes free of charge.</div></div>
          </div>
      </div></div>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8"><h2>Your language, translated by tomorrow</h2><p>Native linguists in {{ $languageRound }}+ languages, from {{ $prices['certified'] }} per page.</p></div>
        <div class="col-lg-4 text-lg-end"><div class="cta-btns">
          <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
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
