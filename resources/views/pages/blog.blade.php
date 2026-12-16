@extends('layouts.frontend')

@section('body_class', 'page-blog')

@section('content')
@php
    $cover = fn ($post) => $post->featuredMedia?->url() ?? $post->ogImageUrl() ?? $seo['og_image_url'];
@endphp
<!-- =========================================================
     PAGE HEADER
========================================================== -->
<section class="page-hero blog-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row align-items-end g-4">
      <div class="col-lg-7">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Blog</li>
          </ol>
        </nav>
        <h1 class="page-title">Guides for documents that cross borders</h1>
        <p class="page-lead">Practical advice on visas, study abroad, legal papers and translation, written by our linguists and immigration specialists.</p>
      </div>
      <div class="col-lg-5">
        <div class="blog-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="postSearch" placeholder="Search articles, e.g. apostille" aria-label="Search articles">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- =========================================================
     FEATURED
========================================================== -->
@if ($featured)
<section class="featured-post-section">
  <div class="container">
    <article class="featured-post">
      <div class="row g-0">
        <div class="col-lg-7">
          <a href="{{ $featured->url() }}" class="fp-img"><img src="{{ $cover($featured) }}" alt="{{ $featured->featuredMedia?->alt ?? $featured->title }}"></a>
        </div>
        <div class="col-lg-5">
          <div class="fp-body">
            <span class="fp-badge"><i class="fa-solid fa-star"></i>Editor's pick</span>
            @if ($featured->category)<span class="post-cat-inline">{{ $featured->category->name }}</span>@endif
            <h2><a href="{{ $featured->url() }}">{{ $featured->title }}</a></h2>
            @if ($featured->excerpt)<p>{{ $featured->excerpt }}</p>@endif
            <div class="post-author lg">
              <span>@if ($featured->author)<strong>{{ $featured->author->name }}</strong>@endif<small><time datetime="{{ $featured->published_at->toDateString() }}">{{ $featured->published_at->format('M j, Y') }}</time>, {{ $featured->readingMinutes() }} min read</small></span>
            </div>
            <a href="{{ $featured->url() }}" class="btn btn-brand">Read the guide</a>
          </div>
        </div>
      </div>
    </article>
  </div>
</section>
@endif

<!-- =========================================================
     POSTS
========================================================== -->
<section class="section posts-section" id="posts">
  <div class="container">
    <div class="posts-toolbar">
      <h2 class="posts-title">Latest articles</h2>
      <div class="rv-filters" role="group" aria-label="Filter by topic">
        <button type="button" class="rv-filter active" data-filter="all">All</button>
        @foreach ($categories as $category)
        <button type="button" class="rv-filter" data-filter="{{ $category->slug }}">{{ $category->name }}</button>
        @endforeach
      </div>
    </div>

    <div class="post-grid" id="postGrid">
      @foreach ($posts as $post)
      <article class="post-card" data-cat="{{ $post->category?->slug ?? 'other' }}">
        <a href="{{ $post->url() }}" class="post-img"><img src="{{ $cover($post) }}" alt="" loading="lazy">@if ($post->category)<span class="post-cat">{{ $post->category->name }}</span>@endif</a>
        <div class="post-body">
          <div class="post-meta"><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->format('M j, Y') }}</time><span>{{ $post->readingMinutes() }} min read</span></div>
          <h3><a href="{{ $post->url() }}">{{ $post->title }}</a></h3>
          @if ($post->excerpt)<p>{{ $post->excerpt }}</p>@endif
          @if ($post->author)<div class="post-author"><span>{{ $post->author->name }}</span></div>@endif
        </div>
      </article>
      @endforeach
    </div>

    <div class="rv-empty" id="postEmpty">
      <i class="fa-regular fa-file-lines"></i>
      <p>No articles match that search yet. Try another word, or ask us your question directly.</p>
      <a href="{{ url('/contact') }}" class="btn btn-outline-ink">Ask a question</a>
    </div>

    <nav class="pager" id="pager" aria-label="Article pages"></nav>
    @if ($posts->hasPages())
    <nav class="text-center mt-3" aria-label="More articles">
      @if ($posts->previousPageUrl())<a href="{{ $posts->previousPageUrl() }}#posts" class="link-arrow me-3">Newer articles</a>@endif
      @if ($posts->nextPageUrl())<a href="{{ $posts->nextPageUrl() }}#posts" class="link-arrow">Older articles</a>@endif
    </nav>
    @endif
  </div>
</section>

<!-- =========================================================
     NEWSLETTER
========================================================== -->
<section class="blog-news-section">
  <div class="container">
    <div class="blog-news">
      <div class="row g-4 align-items-center">
        <div class="col-lg-6">
          <h2>New guides in your inbox, once a month</h2>
          <p>Immigration rule changes, study abroad deadlines and translation tips. No spam, unsubscribe any time.</p>
        </div>
        <div class="col-lg-6">
          <form class="newsletter-form blog-news-form" id="blogNewsForm" method="POST" action="{{ route('newsletter.store') }}" novalidate>
            @csrf
            <input type="hidden" name="source" value="blog">
            <input type="email" class="form-control" id="blogNewsEmail" name="email" placeholder="Your email address" aria-label="Email address" autocomplete="email" required>
            <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button class="btn btn-white" type="submit">Subscribe</button>
          </form>
          <small class="news-msg" id="blogNewsMsg" role="status"></small>
        </div>
      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/blog.js') }}"></script>
@endpush
