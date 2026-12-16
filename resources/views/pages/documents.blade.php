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
            <li class="breadcrumb-item active" aria-current="page">By document</li>
          </ol>
        </nav>
        <h1 class="page-title">Translate any official document, page by page</h1>
        <p class="page-lead mx-auto">From birth certificates to court judgments, we translate stamps, seals and handwritten notes, and match your original's layout.</p>
        <div class="sol-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="docSearch" placeholder="Search a document, e.g. bank statement" aria-label="Search a document, e.g. bank statement" autocomplete="off">
          <button type="button" class="sol-search-clear" aria-label="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
        </div>
        <ul class="sol-stats list-unstyled"><li><strong>{{ $documents->count() }}+</strong><span>document types</span></li><li><strong>1 day</strong><span>typical delivery</span></li><li><strong>100%</strong><span>USCIS acceptance</span></li></ul>
      </div>
    </div>
  </div>
</section>
<div class="container"><nav class="legal-tabs sol-switch" aria-label="Solutions"><a href="{{ url('/languages') }}" class="legal-tab"><i class="fa-solid fa-language"></i>By language</a><a href="{{ url('/documents') }}" class="legal-tab active" aria-current="page"><i class="fa-solid fa-file-lines"></i>By document</a><a href="{{ url('/use-cases') }}" class="legal-tab"><i class="fa-solid fa-route"></i>By use case</a><a href="{{ url('/industries') }}" class="legal-tab"><i class="fa-solid fa-industry"></i>By industry</a></nav></div>

<section class="section doc-dir-section">
  <div class="container">
    <div class="rv-filters doc-cats" role="group" aria-label="Filter by category"><button type="button" class="rv-filter active" data-cat="all">All</button>@foreach ($categories as $category)<button type="button" class="rv-filter" data-cat="{{ $category->value }}"><i class="fa-solid {{ $category->icon() }}"></i>{{ $category->label() }}</button>@endforeach</div>
    <p class="rv-count-line" id="docCount" role="status"></p>
    <div class="doc-grid" id="docGrid">
      @foreach ($documents as $document)
      @php($service = $document->default_service_type?->value ?? 'certified')
      <a class="doc-card" data-cat="{{ $document->category?->value }}" data-search="{{ Str::lower($document->name.' '.$document->description.' '.$document->category?->label()) }}" href="{{ route('order', ['service' => $service]) }}">
        <span class="doc-card-icon"><i class="fa-solid {{ $document->icon ?: 'fa-file-lines' }}"></i></span>
        <span class="doc-card-body">
          <strong>{{ $document->name }}</strong>
          @if ($document->description)<small>{{ $document->description }}</small>@endif
          <span class="doc-card-meta">@if ($pages = config('frontend.document_pages.'.$document->name))<span><i class="fa-regular fa-file"></i>{{ $pages }}</span>@endif<span class="doc-card-price">from {{ $service === 'standard' ? $prices['standard'].' / word' : $prices['certified'] }}</span></span>
        </span>
        <i class="fa-solid fa-chevron-right doc-card-go" aria-hidden="true"></i>
      </a>
      @endforeach
    </div>
    <div class="rv-empty" id="docNone">
      <i class="fa-regular fa-file-lines"></i>
      <p>Not in the list? We translate almost any document. Upload it and we'll confirm the price before you pay.</p>
      <a href="{{ route('order') }}" class="btn btn-outline-ink">Upload your document</a>
    </div>
  </div>
</section>

<section class="section tricky-section bg-ink">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-5">
        <div class="section-head text-start mb-0">
          <h2>The hard parts are what we do best</h2>
          <p>Officials compare translations with originals line by line. We translate everything they'll look for.</p>
        </div>
      </div>
      <div class="col-lg-7">
        <div class="tricky-grid">
          <div class="tricky"><i class="fa-solid fa-stamp"></i><strong>Stamps and seals</strong><p>Translated and placed where they appear on the original.</p></div>
          <div class="tricky"><i class="fa-solid fa-pen-nib"></i><strong>Handwriting</strong><p>Old registers and handwritten notes, read by specialists.</p></div>
          <div class="tricky"><i class="fa-solid fa-table"></i><strong>Tables and grades</strong><p>Rebuilt so columns, totals and grading scales line up.</p></div>
          <div class="tricky"><i class="fa-solid fa-image"></i><strong>Poor scans</strong><p>If something is unreadable, we tell you before we start.</p></div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section photo-tips">
  <div class="container">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-6">
        <div class="section-head text-start mb-4"><h2>No scanner? A phone photo works</h2><p>Follow these four tips and your photo will be as good as a scan.</p></div>
        <ol class="check-steps list-unstyled">
          <li><span>1</span><div><strong>Use daylight</strong><p>Near a window, without the flash, so there's no glare on stamps.</p></div></li>
          <li><span>2</span><div><strong>Lay it flat</strong><p>Put the document on a dark, plain surface and hold the phone straight above it.</p></div></li>
          <li><span>3</span><div><strong>Show all four corners</strong><p>Officials need to see that nothing is cut off.</p></div></li>
          <li><span>4</span><div><strong>Photograph the back too</strong><p>If there's any writing or a stamp on it, we translate that as well.</p></div></li>
        </ol>
      </div>
      <div class="col-lg-6">
        <div class="phone-tip" aria-hidden="true">
          <div class="phone-frame">
            <div class="phone-screen">
              <div class="phone-doc"><span></span><span></span><span></span><span class="short"></span><i class="fa-solid fa-stamp"></i></div>
              <div class="phone-corners"><i></i><i></i><i></i><i></i></div>
              <span class="phone-ok"><i class="fa-solid fa-check"></i>All corners visible</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section faq">
  <div class="container">
    <div class="row g-4 g-lg-5">
      <div class="col-lg-4"><div class="section-head text-start"><h2>Document questions</h2><p>Have something unusual? <a href="{{ url('/contact') }}?topic=quote">Send it to us</a> for a free quote.</p></div></div>
      <div class="col-lg-8"><div class="accordion faq-accordion" id="docFaq">
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#docFaq0" aria-expanded="true">How do you count pages?</button></h3>
            <div id="docFaq0" class="accordion-collapse collapse show" data-bs-parent="#docFaq"><div class="accordion-body">One page is one side of a document with up to 250 words. A two-sided certificate counts as two pages only if the back has text that needs translating.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#docFaq1" aria-expanded="false">Do I need to send the original paper document?</button></h3>
            <div id="docFaq1" class="accordion-collapse collapse" data-bs-parent="#docFaq"><div class="accordion-body">No. A clear scan or photo is enough for a certified translation. You submit the copy of your original together with our translation.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#docFaq2" aria-expanded="false">Can you translate a document with several languages on it?</button></h3>
            <div id="docFaq2" class="accordion-collapse collapse" data-bs-parent="#docFaq"><div class="accordion-body">Yes. Tell us which parts need translating. Text already in the target language is kept as it is.</div></div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#docFaq3" aria-expanded="false">What if my document is very long?</button></h3>
            <div id="docFaq3" class="accordion-collapse collapse" data-bs-parent="#docFaq"><div class="accordion-body">For documents over 20 pages we confirm a delivery date before you pay, and business accounts get volume pricing.</div></div>
          </div>
      </div></div>
    </div>
  </div>
</section>

<section class="cta-banner">
  <div class="container">
    <div class="cta-inner">
      <div class="row align-items-center g-4">
        <div class="col-lg-8"><h2>Upload your document and see the price</h2><p>Most documents are ready in 24 hours.</p></div>
        <div class="col-lg-4 text-lg-end"><div class="cta-btns">
          <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
          <a href="{{ url('/contact') }}" class="btn btn-outline-white btn-lg">Contact us</a>
        </div></div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/solutions.js') }}"></script>
@endpush
