<!-- =========================================================
     FOOTER — reuse on every page
========================================================== -->
<footer class="site-footer" id="contact">
  <div class="container">
    <div class="footer-top">
      <div class="row g-4 g-lg-5">
        <div class="col-lg-4 col-md-12">
          <a class="brand brand-light" href="{{ url('/') }}">
            <span class="brand-mark" aria-hidden="true">
              @if ($site['logo_light_url'])<img src="{{ $site['logo_light_url'] }}" width="40" height="40" alt="">@else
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
          <p class="footer-about">Certified human translation for immigration, education, legal and business documents in 70+ languages.</p>
          <ul class="footer-contact list-unstyled">
            @if ($site['support_phone'])<li><i class="fa-solid fa-phone"></i><a href="{{ $site['phone_href'] }}">{{ $site['support_phone'] }}</a></li>@endif
            @if ($site['support_email'])<li><i class="fa-solid fa-envelope"></i><a href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a></li>@endif
            @if ($site['office_address'])<li><i class="fa-solid fa-location-dot"></i>{{ $site['office_address'] }}</li>@endif
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-title" role="button" tabindex="0">Services</h6>
          <ul class="footer-links list-unstyled">
            <li><a href="{{ url('/certified') }}">Certified translation</a></li>
            <li><a href="{{ url('/standard') }}">Standard translation</a></li>
            <li><a href="#">Notarization</a></li>
            <li><a href="#">Apostille</a></li>
            <li><a href="{{ url('/pricing') }}">Pricing</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-title" role="button" tabindex="0">Solutions</h6>
          <ul class="footer-links list-unstyled">
            <li><a href="{{ url('/languages') }}">By language</a></li>
            <li><a href="{{ url('/documents') }}">By document</a></li>
            <li><a href="{{ url('/use-cases') }}">By use case</a></li>
            <li><a href="{{ url('/industries') }}">By industry</a></li>
            @feature('business_accounts') {{-- switched off: config/features.php --}}
            <li><a href="#">Business accounts</a></li>
            @endfeature
            <li><a href="#">Translation API</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-title" role="button" tabindex="0">Company</h6>
          <ul class="footer-links list-unstyled">
            <li><a href="{{ url('/about') }}">About us</a></li>
            <li><a href="{{ url('/reviews') }}">Reviews</a></li>
            <li><a href="{{ url('/translator') }}">Careers</a></li>
            <li><a href="{{ url('/blog') }}">Blog</a></li>
            <li><a href="{{ url('/contact') }}">Contact</a></li>
          </ul>
        </div>

        <div class="col-lg-2 col-md-3 col-6">
          <h6 class="footer-title" role="button" tabindex="0">Help</h6>
          <ul class="footer-links list-unstyled">
            <li><a href="{{ url('/faq') }}">FAQ</a></li>
            <li><a href="{{ url('/track') }}">Track an order</a></li>
            <li><a href="{{ url('/refund-policy') }}#guarantee">Acceptance guarantee</a></li>
            <li><a href="{{ url('/refund-policy') }}">Refund policy</a></li>
          </ul>
        </div>
      </div>
    </div>

    @unless (isset($errorPage)) {{-- an error page can be rendered without a session, so this form would have no CSRF token --}}
    <div class="footer-newsletter">
      <div class="row align-items-center g-3">
        <div class="col-lg-6">
          <h6>Translation tips and immigration updates, once a month</h6>
        </div>
        <div class="col-lg-6">
          <form class="newsletter-form" id="newsletterForm" method="POST" action="{{ route('newsletter.store') }}" novalidate>
            @csrf
            <input type="email" class="form-control" id="newsEmail" name="email" placeholder="Your email address" aria-label="Email address" maxlength="191" autocomplete="email" required>
            <input type="text" name="website" class="d-none" tabindex="-1" autocomplete="off" aria-hidden="true">
            <button class="btn btn-brand" type="submit">Subscribe</button>
          </form>
          <small class="news-msg" id="newsMsg" role="status"></small>
        </div>
      </div>
    </div>

    @endunless

    <div class="footer-bottom">
      <div class="row align-items-center g-3">
        <div class="col-md-6">
          <p class="mb-0">&copy; <span id="year">{{ now()->year }}</span> {{ $site['footer_copyright'] ?: $site['site_name'] }}</p>
        </div>
        <div class="col-md-6">
          <div class="footer-bottom-right">
            <a href="{{ url('/terms') }}">Terms</a><a href="{{ url('/privacy-policy') }}">Privacy</a><a href="#">Security</a><a href="{{ url('/sitemap') }}">Sitemap</a>
            <div class="footer-social">
              @foreach ($site['socials'] as $label => $social)
              <a href="{{ $social['url'] }}" aria-label="{{ $label }}" target="_blank" rel="noopener"><i class="fa-brands {{ $social['icon'] }}"></i></a>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</footer>
