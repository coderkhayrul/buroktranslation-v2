@php
    // Page sections win; otherwise the defaults from Settings -> Tracking & SEO.
    // @section('x', 'value') escapes its value already; decode once so {{ }} below escapes it exactly once.
    $seoTitle = html_entity_decode(trim($__env->yieldContent('title', $seo['meta_title'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoDescription = html_entity_decode(trim($__env->yieldContent('meta_description', $seo['meta_description'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
    $seoRobots = trim($__env->yieldContent('meta_robots', $seo['robots']));
    $seoImage = trim($__env->yieldContent('og_image', $seo['og_image_url']));
@endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
  <meta name="robots" content="{{ $seoRobots }}">
  <link rel="canonical" href="{{ $seoCanonical }}">

  <!-- Open Graph / social sharing -->
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:site_name" content="{{ $site['site_name'] }}">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDescription }}">
  <meta property="og:url" content="{{ $seoCanonical }}">
  <meta property="og:image" content="{{ $seoImage }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDescription }}">
  <meta name="twitter:image" content="{{ $seoImage }}">

  {{-- Structured data: Organization + WebSite on every page; pages push their own JSON-LD to the "schema" stack. --}}
  @isset($siteSchema)
  <script type="application/ld+json">{!! $siteSchema !!}</script>
  @endisset
  @stack('schema')
