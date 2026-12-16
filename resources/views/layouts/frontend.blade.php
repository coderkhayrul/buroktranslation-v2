<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#1C995E">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="Burok">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @include('partials.frontend.seo-meta')

  @include('partials.frontend.tracking-head')

  <!-- Favicon -->
  @if ($site['favicon_url'])
  <link rel="icon" href="{{ $site['favicon_url'] }}">
  @else
  <link rel="icon" type="image/svg+xml" href="{{ asset('frontend/img/favicon.svg') }}">
  @endif
  <link rel="apple-touch-icon" href="{{ asset('frontend/img/apple-touch-icon.png') }}">
  <link rel="manifest" href="{{ asset('frontend/manifest.json') }}">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <!-- Site styles (shared by every page) -->
  <link rel="stylesheet" href="{{ asset('frontend/css/style.css') }}">
  @stack('styles')

  <!-- Demo-image fallback: swaps any image that fails to load for a placeholder -->
  <script>
    document.addEventListener('error', function (e) {
      var t = e.target;
      if (t.tagName === 'IMG' && !t.dataset.fallback) {
        t.dataset.fallback = '1';
        t.src = 'https://picsum.photos/seed/' + encodeURIComponent(t.alt || 'burok') + '/800/600';
      }
    }, true);
  </script>
</head>
<body @hasSection('body_class') class="@yield('body_class')" @endif>
@include('partials.frontend.tracking-body')

<!-- =========================================================
     HEADER (top bar + navigation)
========================================================== -->
@include('partials.frontend.topbar')

@include('partials.frontend.navbar')

<main>
@yield('content')
</main>

@stack('modals')

<!-- =========================================================
     FOOTER
========================================================== -->
@include('partials.frontend.footer')

<!-- =========================================================
     MOBILE APP TAB BAR (phones only)
========================================================== -->
@include('partials.frontend.mobile-tabbar')

<!-- Back to top -->
<a href="#top" class="back-to-top" id="backToTop" aria-label="Back to top"><i class="fa-solid fa-arrow-up"></i></a>

<!-- Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  $(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
  });
</script>
<script>window.burokPricing = @json($pricingConfig);</script>
<script src="{{ asset('frontend/js/main.js') }}"></script>
@stack('scripts')
</body>
</html>
