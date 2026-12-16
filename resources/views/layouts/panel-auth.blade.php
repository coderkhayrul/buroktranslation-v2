{{--
    Sign-in layout for the staff portals (admin and linguist).
    Sections: title, portal (label next to the logo), brand_url, content, side.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#1C995E">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title') | {{ $site['site_name'] }} @yield('portal', 'Admin')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/admin/img/favicon.svg') }}">

  <!-- apply the saved theme before first paint (no flash) -->
  <script>
    (function () {
      try {
        var t = localStorage.getItem('burokAdminTheme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.setAttribute('data-theme', 'dark');
      } catch (e) {}
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('assets/admin/css/admin.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/css/auth.css') }}">
</head>
<body>

<a href="#main" class="skip-link">Skip to content</a>

<div class="pa-shell">

  <div class="pa-main">
    <div class="pa-top">
      <a href="@yield('brand_url', url('/'))" class="pa-brand">
        <img src="{{ asset('assets/admin/img/favicon.svg') }}" width="36" height="36" alt="">
        <span class="pa-brand-text">Burok<span>@yield('portal', 'Admin')</span></span>
      </a>
      <button type="button" class="tb-btn" id="themeToggle" aria-label="Switch to dark mode"><i class="fa-solid fa-moon"></i></button>
    </div>

    <main class="pa-body" id="main" tabindex="-1">
      <div class="pa-card">
        @yield('content')
      </div>
    </main>

    <footer class="pa-foot">
      <span>&copy; <span id="year">{{ now()->year }}</span> Burok Translation</span>
      <nav aria-label="Footer"><a href="{{ url('/') }}">Website</a><a href="{{ url('/privacy-policy') }}">Privacy</a><a href="{{ url('/contact') }}">Help</a></nav>
    </footer>
  </div>

  <aside class="pa-side" aria-label="About this portal">
    <span class="pa-glow" aria-hidden="true"></span>
    <span class="pa-glow alt" aria-hidden="true"></span>
    <div class="pa-side-inner">
      @yield('side')
    </div>
  </aside>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/admin/js/auth.js') }}"></script>
</body>
</html>
