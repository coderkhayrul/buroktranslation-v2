@extends('layouts.frontend')

@section('body_class', 'page-sitemap')

@section('content')
@php($newest = $groups['posts']->first())
<section class="sol-hero sm-hero">
  <div class="page-hero-bg" aria-hidden="true"></div>
  <div class="container position-relative">
    <div class="row justify-content-center text-center">
      <div class="col-lg-9 col-xl-8">
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb page-crumb justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            <li class="breadcrumb-item active" aria-current="page">Sitemap</li>
          </ol>
        </nav>
        <h1 class="page-title">Sitemap</h1>
        <p class="page-lead mx-auto">Every page on Burok Translation in one place. Search for a page or jump to a section.</p>
        <div class="sol-search">
          <i class="fa-solid fa-magnifying-glass"></i>
          <input type="search" class="form-control" id="smSearch" placeholder="Find a page, e.g. refund or pricing" aria-label="Search pages" autocomplete="off">
          <button type="button" class="sol-search-clear" aria-label="Clear search" hidden><i class="fa-solid fa-xmark"></i></button>
        </div>
        <ul class="sol-stats list-unstyled"><li><strong>{{ 21 + ($newest ? 1 : 0) }}</strong><span>pages</span></li><li><strong>7</strong><span>sections</span></li><li><strong>{{ $groups['updated']->format('M j, Y') }}</strong><span>last updated</span></li></ul>
      </div>
    </div>
  </div>
</section>

<div class="container"><nav class="sm-jumps" aria-label="Sitemap sections"><a href="#sm-main" class="sm-jump"><i class="fa-solid fa-house"></i>Main pages</a><a href="#sm-services" class="sm-jump"><i class="fa-solid fa-layer-group"></i>Services</a><a href="#sm-solutions" class="sm-jump"><i class="fa-solid fa-compass"></i>Solutions</a><a href="#sm-company" class="sm-jump"><i class="fa-solid fa-building"></i>Company</a><a href="#sm-help" class="sm-jump"><i class="fa-solid fa-life-ring"></i>Help</a><a href="#sm-account" class="sm-jump"><i class="fa-solid fa-user"></i>Account</a><a href="#sm-legal" class="sm-jump"><i class="fa-solid fa-scale-balanced"></i>Legal</a></nav></div>

<section class="section sm-section">
  <div class="container">
    <p class="rv-count-line" id="smCount" role="status"></p>
    <div class="sm-grid" id="smGrid">
      <section class="sm-group" id="sm-main">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-house"></i></span>Main pages<span class="sm-count">4</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="home overview of our services, languages and reviews">
            <a href="{{ route('home') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-house"></i></span>
              <span class="sm-text"><strong>Home</strong><small>Overview of our services, languages and reviews</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="home services"><a href="{{ route('home') }}#services">Services</a></li><li class="sm-sub" data-search="home how it works"><a href="{{ route('home') }}#how-it-works">How it works</a></li><li class="sm-sub" data-search="home languages"><a href="{{ route('home') }}#languages">Languages</a></li><li class="sm-sub" data-search="home use cases"><a href="{{ route('home') }}#use-cases">Use cases</a></li><li class="sm-sub" data-search="home reviews"><a href="{{ route('home') }}#reviews">Reviews</a></li><li class="sm-sub" data-search="home price calculator"><a href="{{ route('home') }}#quote">Price calculator</a></li><li class="sm-sub" data-search="home questions"><a href="{{ route('home') }}#faq">Questions</a></li></ul>
          </li>
          <li class="sm-page" data-search="pricing plans, price estimator, add-ons and volume rates">
            <a href="{{ url('/pricing') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-tags"></i></span>
              <span class="sm-text"><strong>Pricing</strong><small>Plans, price estimator, add-ons and volume rates</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="pricing estimate your total"><a href="{{ url('/pricing') }}#estimate">Estimate your total</a></li></ul>
          </li>
          <li class="sm-page" data-search="start your order upload documents, choose delivery and pay">
            <a href="{{ route('order') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-cart-shopping"></i></span>
              <span class="sm-text"><strong>Start your order</strong><small>Upload documents, choose delivery and pay</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="track an order see where your translation is right now">
            <a href="{{ route('track') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-truck-fast"></i></span>
              <span class="sm-text"><strong>Track an order</strong><small>See where your translation is right now</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
        </ul>
      </section>
      <section class="sm-group" id="sm-services">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-layer-group"></i></span>Services<span class="sm-count">2</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="certified translation signed translations for uscis, courts and universities">
            <a href="{{ url('/certified') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-stamp"></i></span>
              <span class="sm-text"><strong>Certified translation</strong><small>Signed translations for USCIS, courts and universities</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="certified translation sample certificate"><a href="{{ url('/certified') }}#sample">Sample certificate</a></li></ul>
          </li>
          <li class="sm-page" data-search="standard translation human translation for business and publishing">
            <a href="{{ url('/standard') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-file-pen"></i></span>
              <span class="sm-text"><strong>Standard translation</strong><small>Human translation for business and publishing</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="standard translation word counter"><a href="{{ url('/standard') }}#count">Word counter</a></li><li class="sm-sub" data-search="standard translation compare services"><a href="{{ url('/standard') }}#compare">Compare services</a></li></ul>
          </li>
        </ul>
      </section>
      <section class="sm-group" id="sm-solutions">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-compass"></i></span>Solutions<span class="sm-count">4</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="by language all 80 languages, translated by native speakers">
            <a href="{{ url('/languages') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-language"></i></span>
              <span class="sm-text"><strong>By language</strong><small>All 80 languages, translated by native speakers</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="by document 35 document types we translate every day">
            <a href="{{ url('/documents') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-file-lines"></i></span>
              <span class="sm-text"><strong>By document</strong><small>35 document types we translate every day</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="by use case green cards, visas, admissions, courts and more">
            <a href="{{ url('/use-cases') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-route"></i></span>
              <span class="sm-text"><strong>By use case</strong><small>Green cards, visas, admissions, courts and more</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled">@foreach ($groups['useCases'] as $case)<li class="sm-sub" data-search="by use case {{ Str::lower($case->title) }}"><a href="{{ url('/use-cases') }}#{{ $case->slug }}">{{ $case->title }}</a></li>@endforeach</ul>
          </li>
          <li class="sm-page" data-search="by industry specialist translation for {{ $groups['industries']->count() }} industries">
            <a href="{{ url('/industries') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-industry"></i></span>
              <span class="sm-text"><strong>By industry</strong><small>Specialist translation for {{ $groups['industries']->count() }} industries</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled">@foreach ($groups['industries'] as $industry)<li class="sm-sub" data-search="by industry {{ Str::lower($industry->title) }}"><a href="{{ url('/industries') }}#{{ $industry->slug }}">{{ $industry->title }}</a></li>@endforeach</ul>
          </li>
        </ul>
      </section>
      <section class="sm-group" id="sm-company">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-building"></i></span>Company<span class="sm-count">{{ 4 + ($newest ? 1 : 0) }}</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="about us our story, values and team">
            <a href="{{ url('/about') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-circle-info"></i></span>
              <span class="sm-text"><strong>About us</strong><small>Our story, values and team</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="about us our team"><a href="{{ url('/about') }}#team">Our team</a></li></ul>
          </li>
          <li class="sm-page" data-search="customer reviews {{ $groups['reviewCount'] }} verified reviews">
            <a href="{{ url('/reviews') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-star"></i></span>
              <span class="sm-text"><strong>Customer reviews</strong><small>{{ number_format($groups['reviewCount']) }} verified reviews</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="become a translator rates, hiring steps and application form">
            <a href="{{ route('translator') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-user-pen"></i></span>
              <span class="sm-text"><strong>Become a translator</strong><small>Rates, hiring steps and application form</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="become a translator apply now"><a href="{{ route('translator') }}#apply">Apply now</a></li></ul>
          </li>
          <li class="sm-page" data-search="blog guides on visas, study abroad and translation">
            <a href="{{ route('blog.index') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-newspaper"></i></span>
              <span class="sm-text"><strong>Blog</strong><small>Guides on visas, study abroad and translation</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            @if ($groups['posts']->count() > 1)
            <ul class="sm-subs list-unstyled">@foreach ($groups['posts']->skip(1) as $post)<li class="sm-sub" data-search="blog {{ Str::lower($post->title) }}"><a href="{{ $post->url() }}">{{ $post->title }}</a></li>@endforeach</ul>
            @endif
            
          </li>
          @if ($newest)
          <li class="sm-page" data-search="{{ Str::lower($newest->title) }} our newest guide">
            <a href="{{ $newest->url() }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-file-lines"></i></span>
              <span class="sm-text"><strong>{{ $newest->title }}</strong><small>Our newest guide</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
          </li>
          @endif
        </ul>
      </section>
      <section class="sm-group" id="sm-help">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-life-ring"></i></span>Help<span class="sm-count">3</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="faq {{ $groups['faqCount'] }} answers to common questions">
            <a href="{{ url('/faq') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-circle-question"></i></span>
              <span class="sm-text"><strong>FAQ</strong><small>{{ $groups['faqCount'] }} answers to common questions</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled">@foreach ($groups['faqTopics'] as $topic)<li class="sm-sub" data-search="faq {{ Str::lower($topic->name) }}"><a href="{{ url('/faq') }}#cat-{{ $topic->slug }}">{{ $topic->name }}</a></li>@endforeach</ul>
          </li>
          <li class="sm-page" data-search="contact us phone, email, whatsapp and our offices">
            <a href="{{ url('/contact') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-envelope"></i></span>
              <span class="sm-text"><strong>Contact us</strong><small>Phone, email, WhatsApp and our offices</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="track an order order status and delivery time">
            <a href="{{ route('track') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-truck-fast"></i></span>
              <span class="sm-text"><strong>Track an order</strong><small>Order status and delivery time</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
        </ul>
      </section>
      <section class="sm-group" id="sm-account">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-user"></i></span>Account<span class="sm-count">2</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="log in access your orders and files">
            <a href="{{ route('login') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-right-to-bracket"></i></span>
              <span class="sm-text"><strong>Log in</strong><small>Access your orders and files</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="create an account free account for faster ordering">
            <a href="{{ route('register') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-user-plus"></i></span>
              <span class="sm-text"><strong>Create an account</strong><small>Free account for faster ordering</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
        </ul>
      </section>
      <section class="sm-group" id="sm-legal">
        <h2><span class="sm-group-icon"><i class="fa-solid fa-scale-balanced"></i></span>Legal<span class="sm-count">3</span></h2>
        <ul class="sm-list list-unstyled">
          <li class="sm-page" data-search="refund policy cancellations, refunds and our guarantee">
            <a href="{{ url('/refund-policy') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-rotate-left"></i></span>
              <span class="sm-text"><strong>Refund policy</strong><small>Cancellations, refunds and our guarantee</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            <ul class="sm-subs list-unstyled"><li class="sm-sub" data-search="refund policy acceptance guarantee"><a href="{{ url('/refund-policy') }}#guarantee">Acceptance guarantee</a></li></ul>
          </li>
          <li class="sm-page" data-search="privacy policy how we collect and protect your information">
            <a href="{{ url('/privacy-policy') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-user-shield"></i></span>
              <span class="sm-text"><strong>Privacy policy</strong><small>How we collect and protect your information</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
          <li class="sm-page" data-search="terms of service the rules for using our website and ordering">
            <a href="{{ url('/terms') }}" class="sm-link">
              <span class="sm-icon"><i class="fa-solid fa-file-contract"></i></span>
              <span class="sm-text"><strong>Terms of service</strong><small>The rules for using our website and ordering</small></span>
              <i class="fa-solid fa-chevron-right sm-go" aria-hidden="true"></i>
            </a>
            
          </li>
        </ul>
      </section>
    </div>
    <div class="rv-empty" id="smNone">
      <i class="fa-solid fa-sitemap"></i>
      <p>No page matches that search. Try another word, or ask us where to find it.</p>
      <a href="{{ url('/contact') }}" class="btn btn-outline-ink">Contact us</a>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/sitemap.js') }}"></script>
@endpush
