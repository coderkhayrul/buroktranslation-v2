{{--
  Standalone shell for error pages. Uses only $errorPage: no settings, session, login state or database.
  Also rendered ahead of time by "php artisan down --render=errors::503".
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#1C995E">
  <meta name="robots" content="@yield('meta_robots')">
  <title>@yield('title')</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset('frontend/img/favicon.svg') }}">

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,600;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
  <link rel="stylesheet" href="{{ asset('frontend/css/style.css') }}">
  @stack('styles')
</head>
<body class="err-standalone">
<header class="err-header">
  <div class="container">
    <a class="brand" href="{{ url('/') }}">
      <span class="brand-mark" aria-hidden="true"><img src="{{ $errorPage['logo_url'] ?? asset('frontend/img/favicon.svg') }}" width="40" height="40" alt=""></span>
      <span class="brand-text">Burok<span>Translation</span></span>
    </a>
  </div>
</header>

<main>
@yield('content')
</main>

<footer class="err-footer">
  <div class="container">&copy; {{ date('Y') }} {{ $errorPage['site_name'] }}</div>
</footer>
</body>
</html>
