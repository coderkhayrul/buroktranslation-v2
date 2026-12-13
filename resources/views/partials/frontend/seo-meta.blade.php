@php
    $seoTitle = trim($__env->yieldContent('title', 'Burok Translation | Certified Document Translation Services'));
    $seoDescription = trim($__env->yieldContent('meta_description', 'Burok Translation provides certified and professional document translation in 70+ languages. Accepted by USCIS, universities and courts. Delivered in as little as 24 hours.'));
    $seoCanonical = trim($__env->yieldContent('canonical', url()->current()));
    $seoRobots = trim($__env->yieldContent('meta_robots', 'index, follow'));
    $seoImage = trim($__env->yieldContent('og_image', asset('frontend/img/icon-512.png')));
@endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
  <meta name="robots" content="{{ $seoRobots }}">
  <link rel="canonical" href="{{ $seoCanonical }}">

  <!-- Open Graph / social sharing -->
  <meta property="og:type" content="@yield('og_type', 'website')">
  <meta property="og:site_name" content="Burok Translation">
  <meta property="og:title" content="{{ $seoTitle }}">
  <meta property="og:description" content="{{ $seoDescription }}">
  <meta property="og:url" content="{{ $seoCanonical }}">
  <meta property="og:image" content="{{ $seoImage }}">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $seoTitle }}">
  <meta name="twitter:description" content="{{ $seoDescription }}">
  <meta name="twitter:image" content="{{ $seoImage }}">
