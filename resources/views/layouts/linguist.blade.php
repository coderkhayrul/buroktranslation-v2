<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#1C995E">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') | {{ $site['site_name'] }} Linguist</title>
  @if ($site['favicon_url'])
  <link rel="icon" href="{{ $site['favicon_url'] }}">
  @else
  <link rel="icon" type="image/svg+xml" href="{{ asset('assets/admin/img/favicon.svg') }}">
  @endif

  <!-- apply the saved theme and sidebar state before first paint (no flash) -->
  <script>
    (function () {
      try {
        var t = localStorage.getItem('burokAdminTheme');
        if (t === 'dark' || (!t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.setAttribute('data-theme', 'dark');
        if (localStorage.getItem('burokAdminSidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed');
      } catch (e) {}
      document.addEventListener('error', function (e) {
        var t = e.target;
        if (t.tagName === 'IMG' && !t.dataset.fallback) { t.dataset.fallback = '1'; t.src = 'https://picsum.photos/seed/' + encodeURIComponent(t.alt || 'burok') + '/120/120'; }
      }, true);
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <!-- Same shell and tokens as the admin panel (#1C995E / #0E2A1F) -->
  <link rel="stylesheet" href="{{ asset('assets/admin/css/admin.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/admin/css/crud.css') }}">
  @stack('styles')
</head>
<body>

<a href="#main" class="skip-link">Skip to content</a>

<div class="admin-shell">

  <!-- =========================================================
       SIDEBAR
  ========================================================== -->
  @include('partials.linguist.sidebar')

  <div class="admin-main">

    <!-- =========================================================
         TOP BAR
    ========================================================== -->
    @include('partials.linguist.topbar')

    <main class="admin-content" id="main" tabindex="-1">
      @yield('content')
    </main>

    @include('partials.linguist.footer')
  </div>
</div>


@stack('modals')

@include('partials.admin.toasts')

<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
  $(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
  });
</script>
<!-- Shell script shared with the admin panel (sidebar, theme, toasts, forms) -->
<script src="{{ asset('assets/admin/js/admin.js') }}"></script>
<script src="{{ asset('assets/admin/js/crud.js') }}"></script>
<script src="{{ asset('assets/admin/js/linguist.js') }}"></script>
@if (session('status'))
<script>
  $(function () { window.adminToast(@json(session('status'))); });
</script>
@endif
@stack('scripts')
</body>
</html>
