@extends('layouts.frontend')

@section('body_class', 'page-faq')

@section('content')
<section class="sol-hero faq-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-9 col-xl-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><span>Help</span></li>
            <li class="breadcrumb-item active" aria-current="page">FAQ</li>
          </ol>
        </nav>
        <h1 class="page-title">How can we help?</h1>
        <p class="page-lead mx-auto">Answers to the {{ $faqCount }} questions customers ask us most. Search, or pick a topic below.</p>
        <div class="sol-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="faqSearch" placeholder="Search, e.g. USCIS, refund, apostille" aria-label="Search the FAQ" autocomplete="off">
          <button type="button" class="sol-search-clear" aria-label="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="faq-popular">
          <span>Popular:</span>
          <button type="button" data-term="USCIS">USCIS</button>
          <button type="button" data-term="refund">Refunds</button>
          <button type="button" data-term="how long">Delivery time</button>
          <button type="button" data-term="apostille">Apostille</button>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="faq-cats-section">
  <div class="container">
    <div class="faq-cats">@foreach ($groups as $group)<a href="#cat-{{ $group['key'] }}" class="faq-cat" data-cat="{{ $group['key'] }}"><span class="faq-cat-icon"><i class="fa-solid {{ $group['icon'] }}"></i></span><strong>{{ $group['name'] }}</strong><small>{{ $group['faqs']->count() }} {{ Str::plural('question', $group['faqs']->count()) }}</small></a>@endforeach</div>
  </div>
</section>

<section class="section faq-main">
  <div class="container">
    <div class="row g-4 g-xl-5">
      <div class="col-lg-3 d-none d-lg-block">
        <nav class="faq-side" aria-label="FAQ topics">
          <h3>Topics</h3>
          <ul class="list-unstyled">@foreach ($groups as $group)<li><a href="#cat-{{ $group['key'] }}" data-cat="{{ $group['key'] }}"><i class="fa-solid {{ $group['icon'] }}"></i>{{ $group['name'] }}</a></li>@endforeach</ul>
          <a href="{{ url('/contact') }}" class="faq-side-help"><i class="fa-regular fa-comments"></i><span><strong>Still stuck?</strong><small>We reply in about 10 minutes</small></span></a>
        </nav>
      </div>
      <div class="col-lg-9">
        <p class="rv-count-line" id="faqCount" role="status"></p>
          @foreach ($groups as $group)
          <section class="faq-group" id="cat-{{ $group['key'] }}" data-cat="{{ $group['key'] }}">
            <h2><span class="faq-cat-icon sm"><i class="fa-solid {{ $group['icon'] }}"></i></span>{{ $group['name'] }}</h2>
            <div class="accordion faq-accordion">
            @foreach ($group['faqs'] as $faq)
            @php($anchor = $faq['anchor'])
            <div class="accordion-item faq-item" id="{{ $anchor }}">
              <h3 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $anchor }}-a" aria-expanded="false" aria-controls="{{ $anchor }}-a">{{ $faq['question'] }}</button></h3>
              <div id="{{ $anchor }}-a" class="accordion-collapse collapse">
                <div class="accordion-body">
                  {!! $faq['answer'] !!}
                  <div class="faq-tools">
                    <span class="faq-helpful">Helpful? <button type="button" data-vote="yes" aria-label="Yes, helpful"><i class="fa-regular fa-thumbs-up"></i></button><button type="button" data-vote="no" aria-label="Not helpful"><i class="fa-regular fa-thumbs-down"></i></button></span>
                    <button type="button" class="faq-copy" data-q="{{ $anchor }}"><i class="fa-solid fa-link"></i>Copy link</button>
                  </div>
                </div>
              </div>
            </div>
            @endforeach
            </div>
          </section>
          @endforeach
        <div class="rv-empty" id="faqNone">
          <i class="fa-regular fa-circle-question"></i>
          <p>We couldn't find an answer for that. Ask us directly and a real person will reply.</p>
          <a href="{{ url('/contact') }}" class="btn btn-outline-ink">Ask a question</a>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section bg-mint faq-contact">
  <div class="container">
    <div class="row justify-content-center"><div class="col-lg-7 text-center"><div class="section-head"><h2>Didn't find your answer?</h2><p>Our support team works around the clock.</p></div></div></div>
    <div class="row g-3 g-lg-4">
      <div class="col-md-4"><a href="{{ url('/contact') }}" class="help-link"><span class="channel-icon"><i class="fa-regular fa-comments"></i></span><span><strong>Send a message</strong><small>Reply in about 10 minutes</small></span></a></div>
      <div class="col-md-4"><a href="{{ $site['phone_href'] }}" class="help-link"><span class="channel-icon"><i class="fa-solid fa-phone"></i></span><span><strong>{{ $site['support_phone'] }}</strong><small>24 hours, 7 days</small></span></a></div>
      <div class="col-md-4"><a href="mailto:{{ $site['support_email'] }}" class="help-link"><span class="channel-icon"><i class="fa-solid fa-envelope"></i></span><span><strong>Email support</strong><small>Reply within 1 hour</small></span></a></div>
    </div>
  </div>
</section>
@endsection

@push('modals')
<div class="copy-toast" id="copyToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span>Link copied</span></div>
@endpush

@push('scripts')
<script src="{{ asset('frontend/js/faq.js') }}"></script>
@endpush
