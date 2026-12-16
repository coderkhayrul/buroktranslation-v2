@extends('layouts.frontend')

@section('body_class', 'page-reviews')

@section('content')
<!-- =========================================================
     PAGE HEADER + RATING SUMMARY
========================================================== -->
<section class="page-hero reviews-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row g-4 g-lg-5 align-items-center">
      <div class="col-lg-6">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Customer reviews</li>
          </ol>
        </nav>
        <h1 class="page-title">What our customers say</h1>
        <p class="page-lead">Every review comes from a verified order. We publish the good, the average and the critical, and we reply to each one.</p>
        <div class="review-sources mt-4">
          <span><i class="fa-brands fa-google"></i>Google 4.9</span>
          <span><i class="fa-solid fa-star"></i>Trustpilot 4.8</span>
          <span><i class="fa-solid fa-circle-check"></i>{{ number_format($summary['count']) }} verified</span>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="rating-card">
          <div class="rating-big">
            <strong>{{ number_format($summary['average'], 1) }}</strong>
            <span class="stars" aria-label="{{ number_format($summary['average'], 1) }} out of 5 stars">@include('partials.frontend.stars', ['value' => $summary['average']])</span>
            <small>{{ number_format($summary['count']) }} {{ Str::plural('review', $summary['count']) }}</small>
          </div>
          <ul class="rating-bars list-unstyled">
            @foreach ($summary['distribution'] as $stars => $percent)
            <li><span>{{ $stars }} <i class="fa-solid fa-star"></i></span><div class="bar"><i style="--w:{{ $percent }}%"></i></div><small>{{ $percent > 0 && $percent < 1 ? '<1' : round($percent) }}%</small></li>
            @endforeach
          </ul>
          <a href="{{ route('account.orders.index') }}" class="btn btn-brand w-100"><i class="fa-regular fa-pen-to-square"></i>Write a review</a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     FEATURED REVIEW
========================================================== -->
@if ($featured)
<section class="featured-review-section">
  <div class="container">
    <figure class="featured-review">
      <i class="fa-solid fa-quote-left fr-mark" aria-hidden="true"></i>
      <blockquote>{{ $featured->body }}</blockquote>
      <figcaption>
        <span class="rv-initials" aria-hidden="true">{{ Str::upper(collect(preg_split('/\s+/', trim($featured->author_name)))->map(fn ($w) => Str::substr($w, 0, 1))->take(2)->implode('')) }}</span>
        <span><strong>{{ $featured->author_name }}</strong><small>{{ collect([$reviewData->pair($featured), $featured->order?->purpose?->label()])->filter()->implode(', ') ?: ($featured->author_location ?? 'Verified order') }}</small></span>
        <span class="stars" aria-label="{{ $featured->rating }} out of 5 stars">@include('partials.frontend.stars', ['value' => $featured->rating])</span>
      </figcaption>
    </figure>
  </div>
</section>
@endif

<!-- =========================================================
     REVIEWS LIST
========================================================== -->
<section class="section reviews-list-section" id="all-reviews">
  <div class="container">

    <div class="rv-toolbar">
      <div class="rv-filters" role="group" aria-label="Filter reviews">
        <button type="button" class="rv-filter active" data-filter="all">All</button>
        <button type="button" class="rv-filter" data-filter="immigration">Immigration</button>
        <button type="button" class="rv-filter" data-filter="academic">Academic</button>
        <button type="button" class="rv-filter" data-filter="legal">Legal</button>
        <button type="button" class="rv-filter" data-filter="business">Business</button>
        <button type="button" class="rv-filter" data-filter="medical">Medical</button>
      </div>
      <div class="rv-tools">
        <div class="rv-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="rvSearch" placeholder="Search reviews" aria-label="Search reviews">
        </div>
        <select class="form-select" id="rvSort" aria-label="Sort reviews">
          <option value="newest">Newest</option>
          <option value="helpful">Most helpful</option>
          <option value="high">Highest rating</option>
          <option value="low">Lowest rating</option>
        </select>
      </div>
    </div>

    <p class="rv-count-line" id="rvCountLine" role="status"></p>

    <div class="rv-grid" id="rvGrid">
      @foreach ($reviewList as $review)
      @php($pair = $reviewData->pair($review))
      <article class="rv-card" data-cat="{{ $reviewData->filterKey($review) }}" data-rating="{{ $review->rating }}" data-date="{{ $review->created_at?->toDateString() }}" data-helpful="0">
        <header class="rv-head">
          <span class="rv-initials" aria-hidden="true">{{ Str::upper(collect(preg_split('/\s+/', trim($review->author_name)))->map(fn ($w) => Str::substr($w, 0, 1))->take(2)->implode('')) }}</span>
          <div class="rv-who"><strong>{{ $review->author_name }}</strong>@if ($review->author_location)<small>{{ $review->author_location }}</small>@endif</div>
          @if ($review->order_id)<span class="rv-verified" title="Verified order"><i class="fa-solid fa-circle-check"></i>Verified</span>@endif
        </header>
        <div class="rv-meta"><span class="stars" aria-label="{{ $review->rating }} out of 5 stars">@include('partials.frontend.stars', ['value' => $review->rating])</span><time datetime="{{ $review->created_at?->toDateString() }}">{{ $review->created_at?->format('M j, Y') }}</time></div>
        @if ($review->title)<h3>{{ $review->title }}</h3>@endif
        <p>{{ $review->body }}</p>
        <div class="rv-tags">@if ($review->order?->service_type)<span>{{ $review->order->service_type->label() }}</span>@endif @if ($pair)<span>{{ $pair }}</span>@endif @if ($review->order?->purpose)<span>{{ $review->order->purpose->label() }}</span>@endif</div>
        <button type="button" class="rv-helpful" aria-pressed="false"><i class="fa-regular fa-thumbs-up"></i>Helpful <span class="rv-count">0</span></button>
      </article>
      @endforeach
    </div>

    <div class="rv-empty" id="rvEmpty">
      <i class="fa-regular fa-face-meh"></i>
      <p>No reviews match that search. Try another word or show all reviews.</p>
      <button type="button" class="btn btn-outline-ink" id="rvReset">Show all reviews</button>
    </div>

    <div class="text-center mt-4">
      <button type="button" class="btn btn-outline-ink btn-lg" id="rvMore">Show more reviews</button>
      @if ($reviewList->hasPages())
      <nav class="mt-3" aria-label="Review pages">
        @if ($reviewList->previousPageUrl())<a href="{{ $reviewList->previousPageUrl() }}#all-reviews" class="link-arrow me-3">Newer reviews</a>@endif
        @if ($reviewList->nextPageUrl())<a href="{{ $reviewList->nextPageUrl() }}#all-reviews" class="link-arrow">Older reviews</a>@endif
      </nav>
      @endif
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
          <h2>Join 18,400 happy customers</h2>
          <p>Certified translations from {{ $prices['certified'] }} per page, delivered in 24 hours.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
          <div class="cta-btns">
            <a href="{{ route('order') }}" class="btn btn-white btn-lg">Start your order</a>
            <a href="{{ url('/pricing') }}" class="btn btn-outline-white btn-lg">See pricing</a>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection


@push('scripts')
<script src="{{ asset('frontend/js/reviews.js') }}"></script>
@endpush
