<!-- Navigation bar (sticks to the top while scrolling) -->
<nav class="navbar navbar-expand-lg main-nav sticky-top" id="mainNav">
  <div class="container">
    <a class="navbar-brand brand" href="{{ url('/') }}">
      <span class="brand-mark" aria-hidden="true">
      @if ($site['logo_url'])<img src="{{ $site['logo_url'] }}" width="40" height="40" alt="">@else
        <svg viewBox="0 0 40 40" width="40" height="40">
          <rect width="40" height="40" rx="11" fill="#1C995E"/>
          <path d="M9 12.5c0-1.9 1.6-3.5 3.5-3.5h9c1.9 0 3.5 1.6 3.5 3.5v6c0 1.9-1.6 3.5-3.5 3.5H16l-4.2 3.4c-.5.4-1.3 0-1.3-.6V22A3.5 3.5 0 0 1 9 18.5v-6Z" fill="#fff"/>
          <path d="M27.5 16H28c1.7 0 3 1.3 3 3v5.5c0 1.5-1 2.7-2.4 3v2.4c0 .6-.7.9-1.1.5L24 27.5h-4.5c-1.4 0-2.6-.9-2.9-2.2" fill="none" stroke="#BFF0D5" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>
          <path d="M13 13.8h8M13 17.4h5.5" stroke="#1C995E" stroke-width="2" stroke-linecap="round"/>
        </svg>
      @endif
      </span>
      <span class="brand-text">Burok<span>Translation</span></span>
    </a>

    <!-- Mobile / tablet app-bar actions -->
    <div class="appbar-actions d-lg-none">
      <a href="{{ $site['phone_href'] }}" class="appbar-btn" aria-label="Call support"><i class="fa-solid fa-phone"></i></a>
      <button class="appbar-btn navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#navMenu" aria-controls="navMenu" aria-label="Open menu">
        <span class="toggler-bar"></span><span class="toggler-bar"></span><span class="toggler-bar"></span>
      </button>
    </div>

    <!-- Menu: inline on desktop, slide-in drawer on tablet & mobile -->
    <div class="offcanvas offcanvas-end nav-drawer" tabindex="-1" id="navMenu" aria-labelledby="navMenuLabel">
      <div class="offcanvas-header">
        <a class="brand" href="{{ url('/') }}" id="navMenuLabel">
          <span class="brand-mark" aria-hidden="true"><img src="{{ $site['logo_url'] ?? asset('frontend/img/favicon.svg') }}" width="36" height="36" alt=""></span>
          <span class="brand-text">Burok<span>Translation</span></span>
        </a>
        <button type="button" class="drawer-close" data-bs-dismiss="offcanvas" aria-label="Close menu"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="offcanvas-body">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link @if (request()->is('/')) active @endif" @if (request()->is('/')) aria-current="page" @endif href="{{ url('/') }}">Home</a></li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle @if (request()->is('certified', 'standard')) active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Services</a>
          <ul class="dropdown-menu nav-dropdown">
            <li><a class="dropdown-item" href="{{ url('/certified') }}"><i class="fa-solid fa-stamp"></i><span><strong>Certified Translation</strong><small>Signed, official, from {{ $prices['certified'] }} per page</small></span></a></li>
            <li><a class="dropdown-item" href="{{ url('/standard') }}"><i class="fa-solid fa-file-pen"></i><span><strong>Standard Translation</strong><small>Editable files, from {{ $prices['standard'] }} per word</small></span></a></li>
            <li><a class="dropdown-item" href="#"><i class="fa-solid fa-stamp"></i><span><strong>Notarization &amp; Apostille</strong><small>Add-ons for official submissions</small></span></a></li>
            @feature('business_accounts') {{-- switched off: config/features.php --}}
            <li><a class="dropdown-item" href="#"><i class="fa-solid fa-building"></i><span><strong>Business Accounts</strong><small>Team billing and volume rates</small></span></a></li>
            @endfeature
          </ul>
        </li>

        <li class="nav-item dropdown dropdown-mega">
          <a class="nav-link dropdown-toggle @if (request()->is('languages', 'documents', 'use-cases', 'industries')) active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Solutions</a>
          <div class="dropdown-menu mega-menu">
            <div class="row g-4">
              <div class="col-lg-3 col-6">
                <h6><a href="{{ url('/languages') }}">By language</a></h6>
                <a href="{{ url('/languages') }}?q=Spanish">Spanish</a><a href="{{ url('/languages') }}?q=Arabic">Arabic</a><a href="{{ url('/languages') }}?q=Chinese">Chinese</a><a href="{{ url('/languages') }}?q=Bengali">Bengali</a><a href="{{ url('/languages') }}?q=French">French</a><a href="{{ url('/languages') }}" class="mega-all">All 70+ languages</a>
              </div>
              <div class="col-lg-3 col-6">
                <h6><a href="{{ url('/documents') }}">By document</a></h6>
                <a href="{{ url('/documents') }}?q=Birth%20certificate">Birth certificate</a><a href="{{ url('/documents') }}?q=Transcripts">Diploma &amp; transcripts</a><a href="{{ url('/documents') }}?q=Marriage%20certificate">Marriage certificate</a><a href="{{ url('/documents') }}?q=Bank%20statement">Bank statement</a><a href="{{ url('/documents') }}?q=Driver">Driver's license</a><a href="{{ url('/documents') }}" class="mega-all">All document types</a>
              </div>
              <div class="col-lg-3 col-6">
                <h6><a href="{{ url('/use-cases') }}">By use case</a></h6>
                <a href="{{ url('/use-cases') }}#green-card">Immigration (USCIS)</a><a href="{{ url('/use-cases') }}#admission">University admission</a><a href="{{ url('/use-cases') }}#court">Court &amp; legal</a><a href="{{ url('/use-cases') }}#medical">Medical records</a><a href="{{ url('/use-cases') }}#visa">Visa applications</a><a href="{{ url('/use-cases') }}" class="mega-all">All use cases</a>
              </div>
              <div class="col-lg-3 col-6">
                <h6><a href="{{ url('/industries') }}">By industry</a></h6>
                <a href="{{ url('/industries') }}#legal">Legal</a><a href="{{ url('/industries') }}#education">Education</a><a href="{{ url('/industries') }}#healthcare">Healthcare</a><a href="{{ url('/industries') }}#finance">Finance and banking</a><a href="{{ url('/industries') }}#technology">Technology</a><a href="{{ url('/industries') }}" class="mega-all">All industries</a>
              </div>
              <div class="col-12">
                <div class="mega-promo">
                  <i class="fa-solid fa-shield-halved"></i>
                  <p>Every certified translation is covered by our acceptance guarantee.</p>
                  <a href="{{ url('/refund-policy') }}#guarantee" class="link-arrow">How the guarantee works</a>
                </div>
              </div>
            </div>
          </div>
        </li>

        <li class="nav-item"><a class="nav-link @if (request()->is('pricing')) active @endif" @if (request()->is('pricing')) aria-current="page" @endif href="{{ url('/pricing') }}">Pricing</a></li>

        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle @if (request()->is('about', 'reviews', 'translator', 'blog', 'blog/*')) active @endif" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Company</a>
          <ul class="dropdown-menu nav-dropdown nav-dropdown-sm">
            <li><a class="dropdown-item" href="{{ url('/about') }}">About us</a></li>
            <li><a class="dropdown-item" href="{{ url('/reviews') }}">Customer reviews</a></li>
            <li><a class="dropdown-item" href="{{ url('/translator') }}">Become a translator</a></li>
            <li><a class="dropdown-item" href="{{ url('/blog') }}">Blog</a></li>
          </ul>
        </li>

        <li class="nav-item"><a class="nav-link @if (request()->is('contact')) active @endif" @if (request()->is('contact')) aria-current="page" @endif href="{{ url('/contact') }}">Contact</a></li>
      </ul>

      <div class="nav-actions">
        @auth
        <a href="{{ route('account.dashboard') }}" class="btn btn-ghost" aria-label="My account"><i class="fa-regular fa-user"></i><span class="login-text">My account</span></a>
        @else
        <a href="{{ route('login') }}" class="btn btn-ghost" aria-label="Log in" @if (request()->is('login', 'register')) aria-current="page" @endif><i class="fa-regular fa-user"></i><span class="login-text">Log in</span></a>
        @endauth
        <a href="{{ url('/order') }}" class="btn btn-brand">Order now</a>
      </div>

      <!-- Drawer extras (tablet & mobile only) -->
      <div class="drawer-help d-lg-none">
        <div class="drawer-help-icon"><i class="fa-solid fa-headset"></i></div>
        <div>
          <strong>Need help choosing?</strong>
          <span>Our team replies in about 10 minutes, any time.</span>
          <a href="{{ $site['phone_href'] }}">{{ $site['support_phone'] }}</a>
        </div>
      </div>
      <div class="drawer-social d-lg-none">
        @foreach ($site['socials'] as $label => $social)
        <a href="{{ $social['url'] }}" aria-label="{{ $label }}" target="_blank" rel="noopener"><i class="fa-brands {{ $social['icon'] }}"></i></a>
        @endforeach
      </div>
      </div>
    </div>
  </div>
</nav>
