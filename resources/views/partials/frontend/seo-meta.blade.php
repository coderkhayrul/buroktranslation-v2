@php
    // Priority: $pageSeo from the page's controller (Content -> Pages can override it), then @section values,
    // then the defaults from Settings -> Tracking & SEO.
    // @section('x', 'value') escapes its value already; decode once so {{ }} below escapes it exactly once.
    $p = array_filter($pageSeo ?? [], fn ($v) => $v !== null && $v !== '');
    $seoTitle = $p['title'] ?? html_entity_decode(trim($__env->yieldContent('title', $seo['meta_title'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoDescription = $p['description'] ?? html_entity_decode(trim($__env->yieldContent('meta_description', $seo['meta_description'])), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $seoCanonical = $p['canonical'] ?? trim($__env->yieldContent('canonical', url()->current()));
    $seoRobots = $p['robots'] ?? trim($__env->yieldContent('meta_robots', $seo['robots']));
    $seoImage = $p['og_image'] ?? trim($__env->yieldContent('og_image', $seo['og_image_url']));
    $ogTitle = $p['og_title'] ?? $seoTitle;
    $ogDescription = $p['og_description'] ?? $seoDescription;
    $ogType = $p['og_type'] ?? trim($__env->yieldContent('og_type', 'website'));
@endphp
  <title>{{ $seoTitle }}</title>
  <meta name="description" content="{{ $seoDescription }}">
  <meta name="robots" content="{{ $seoRobots }}">
  <link rel="canonical" href="{{ $seoCanonical }}">
  @isset($p['prev'])<link rel="prev" href="{{ $p['prev'] }}">@endisset
  @isset($p['next'])<link rel="next" href="{{ $p['next'] }}">@endisset

  <!-- Open Graph / social sharing -->
  <meta property="og:type" content="{{ $ogType }}">
  <meta property="og:site_name" content="{{ $site['site_name'] }}">
  <meta property="og:title" content="{{ $ogTitle }}">
  <meta property="og:description" content="{{ $ogDescription }}">
  <meta property="og:url" content="{{ $seoCanonical }}">
  <meta property="og:image" content="{{ $seoImage }}">
  @isset($p['published_time'])<meta property="article:published_time" content="{{ $p['published_time'] }}">@endisset
  @isset($p['modified_time'])<meta property="article:modified_time" content="{{ $p['modified_time'] }}">@endisset
  @isset($p['section'])<meta property="article:section" content="{{ $p['section'] }}">@endisset
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="{{ $ogTitle }}">
  <meta name="twitter:description" content="{{ $ogDescription }}">
  <meta name="twitter:image" content="{{ $seoImage }}">

  {{-- Structured data: Organization + WebSite on every page; controllers pass $pageSchemas (encoded JSON-LD), views may push to "schema". --}}
  @isset($siteSchema)
  <script type="application/ld+json">{!! $siteSchema !!}</script>
  @endisset
  @foreach (($pageSchemas ?? []) as $pageSchema)
  <script type="application/ld+json">{!! $pageSchema !!}</script>
  @endforeach
  @stack('schema')
