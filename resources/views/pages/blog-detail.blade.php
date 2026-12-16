@extends('layouts.frontend')

@section('body_class', 'page-article')

@section('content')
@php
    $cover = fn ($item) => $item->featuredMedia?->url() ?? $item->ogImageUrl() ?? $seo['og_image_url'];
@endphp
<!-- reading progress -->
<div class="read-progress" aria-hidden="true"><span id="readBar"></span></div>

<!-- =========================================================
     ARTICLE HEADER
========================================================== -->
<section class="article-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center">
      <div class="col-lg-9 col-xl-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item"><a href="{{ route('blog.index') }}">Blog</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $post->category?->name ?? 'Article' }}</li>
          </ol>
        </nav>
        @if ($post->category)<span class="post-cat-inline">{{ $post->category->name }}</span>@endif
        <h1 class="article-title">{{ $post->title }}</h1>
        @if ($post->excerpt)<p class="article-dek">{{ $post->excerpt }}</p>@endif
        <div class="article-meta">
          @if ($post->author)
          <div class="post-author lg">
            <span><strong>{{ $post->author->name }}</strong><small>{{ $site['site_name'] }}</small></span>
          </div>
          @endif
          <ul class="meta-list list-unstyled">
            <li><i class="fa-regular fa-calendar"></i><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time></li>
            <li><i class="fa-regular fa-clock"></i>{{ $post->readingMinutes() }} min read</li>
            @if ($post->updated_at && $post->updated_at->gt($post->published_at->copy()->addDay()))
            <li><i class="fa-solid fa-rotate"></i>Updated {{ $post->updated_at->format('M j, Y') }}</li>
            @endif
          </ul>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="container">
  <figure class="article-cover">
    <img src="{{ $cover($post) }}" alt="{{ $post->featuredMedia?->alt ?? $post->title }}">
  </figure>
</div>

<!-- =========================================================
     ARTICLE + SIDEBAR
========================================================== -->
<section class="article-section">
  <div class="container">
    <div class="row g-4 g-xl-5 justify-content-center">

      <!-- share rail (desktop) -->
      <div class="col-xl-1 d-none d-xl-block">
        <div class="share-rail" aria-label="Share this article">
          <span>Share</span>
          <a href="#" class="share-btn" data-share="facebook" aria-label="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="#" class="share-btn" data-share="x" aria-label="Share on X"><i class="fa-brands fa-x-twitter"></i></a>
          <a href="#" class="share-btn" data-share="linkedin" aria-label="Share on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#" class="share-btn" data-share="whatsapp" aria-label="Share on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
          <button type="button" class="share-btn copy-link" aria-label="Copy link"><i class="fa-solid fa-link"></i></button>
        </div>
      </div>

      <div class="col-lg-8 col-xl-7">
        <!-- table of contents (phones & tablets) -->
        <details class="toc-mobile d-lg-none">
          <summary><i class="fa-solid fa-list-ul"></i>In this article</summary>
          <ol class="toc-list" data-toc></ol>
        </details>

        <article class="article-body" id="articleBody">
          {!! $body !!}
        </article>

        <!-- tags + share (all sizes) -->
        <div class="article-foot">
          <div class="tag-list">
            <a href="{{ route('blog.index') }}">{{ $post->category?->name ?? 'All articles' }}</a>
          </div>
          <div class="share-inline">
            <span>Share</span>
            <a href="#" class="share-btn" data-share="facebook" aria-label="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
            <a href="#" class="share-btn" data-share="x" aria-label="Share on X"><i class="fa-brands fa-x-twitter"></i></a>
            <a href="#" class="share-btn" data-share="linkedin" aria-label="Share on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
            <a href="#" class="share-btn" data-share="whatsapp" aria-label="Share on WhatsApp"><i class="fa-brands fa-whatsapp"></i></a>
            <button type="button" class="share-btn copy-link" aria-label="Copy link"><i class="fa-solid fa-link"></i></button>
          </div>
        </div>

        <!-- helpful? -->
        <div class="helpful-box" id="helpfulBox">
          <span>Was this guide helpful?</span>
          <div class="helpful-btns">
            <button type="button" class="btn btn-outline-ink" data-helpful="yes"><i class="fa-regular fa-thumbs-up"></i>Yes</button>
            <button type="button" class="btn btn-outline-ink" data-helpful="no"><i class="fa-regular fa-thumbs-down"></i>No</button>
          </div>
        </div>

        <!-- author -->
        @if ($post->author)
        <div class="author-box">
          <div>
            <small>Written by</small>
            <h3>{{ $post->author->name }}</h3>
            <p>Part of the {{ $site['site_name'] }} team, writing about visas, documents and moving abroad.</p>
            <a href="{{ url('/about') }}#team" class="link-arrow">More about our team</a>
          </div>
        </div>
        @endif

        <!-- prev / next -->
        @if ($previous || $next)
        <nav class="post-nav" aria-label="More articles">
          @if ($previous)<a href="{{ $previous->url() }}" class="post-nav-link"><small><i class="fa-solid fa-arrow-left"></i>Previous</small><strong>{{ $previous->title }}</strong></a>@endif
          @if ($next)<a href="{{ $next->url() }}" class="post-nav-link next"><small>Next<i class="fa-solid fa-arrow-right"></i></small><strong>{{ $next->title }}</strong></a>@endif
        </nav>
        @endif
      </div>

      <!-- sidebar -->
      <div class="col-lg-4 col-xl-4">
        <aside class="article-aside">
          <nav class="toc-card d-none d-lg-block" aria-label="Table of contents">
            <h3>In this article</h3>
            <ol class="toc-list" data-toc></ol>
          </nav>
          <div class="aside-cta">
            <span class="aside-cta-icon"><i class="fa-solid fa-stamp"></i></span>
            <h3>Need a certified translation?</h3>
            <p>Certified, accepted by USCIS, and ready in 24 hours.</p>
            <div class="aside-price"><strong>{{ $prices['certified'] }}</strong><span>per page</span></div>
            <a href="{{ route('order') }}?service=certified&amp;purpose=immigration" class="btn btn-white w-100">Start your order</a>
          </div>
          @if ($popular->isNotEmpty())
          <div class="aside-popular d-none d-lg-block">
            <h3>Popular guides</h3>
            <ol class="popular-list list-unstyled">
              @foreach ($popular as $item)
              <li><a href="{{ $item->url() }}"><span>{{ $loop->iteration }}</span>{{ $item->title }}</a></li>
              @endforeach
            </ol>
          </div>
          @endif
        </aside>
      </div>

    </div>
  </div>
</section>

<!-- =========================================================
     RELATED
========================================================== -->
@if ($related->isNotEmpty())
<section class="section related-section bg-mint">
  <div class="container">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
      <h2 class="posts-title mb-0">Keep reading</h2>
      <a href="{{ route('blog.index') }}" class="link-arrow">All articles</a>
    </div>
    <div class="row g-4">
      @foreach ($related as $item)
      <div class="col-md-4">
        <article class="post-card">
          <a href="{{ $item->url() }}" class="post-img"><img src="{{ $cover($item) }}" alt="" loading="lazy">@if ($item->category)<span class="post-cat">{{ $item->category->name }}</span>@endif</a>
          <div class="post-body">
            <div class="post-meta"><time datetime="{{ $item->published_at->toDateString() }}">{{ $item->published_at->format('M j, Y') }}</time><span>{{ $item->readingMinutes() }} min read</span></div>
            <h3><a href="{{ $item->url() }}">{{ $item->title }}</a></h3>
          </div>
        </article>
      </div>
      @endforeach
    </div>
  </div>
</section>
@endif
@endsection

@push('modals')
<!-- copy-link toast -->
<div class="copy-toast" id="copyToast" role="status" aria-live="polite"><i class="fa-solid fa-circle-check"></i><span>Link copied</span></div>
@endpush

@push('scripts')
<script src="{{ asset('frontend/js/blog.js') }}"></script>
@endpush
