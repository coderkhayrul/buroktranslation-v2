<header class="site-header" id="top">

  <!-- Top bar -->
  <div class="topbar d-none d-md-block">
    <div class="container">
      <div class="row align-items-center">
        <div class="col-lg-7 col-md-8">
          <ul class="topbar-info list-unstyled mb-0">
            @if ($site['support_phone'])<li><i class="fa-solid fa-phone"></i><a href="{{ $site['phone_href'] }}">{{ $site['support_phone'] }}</a></li>@endif
            @if ($site['support_email'])<li><i class="fa-solid fa-envelope"></i><a href="mailto:{{ $site['support_email'] }}">{{ $site['support_email'] }}</a></li>@endif
            @if ($site['support_hours'])<li class="d-none d-lg-flex"><i class="fa-solid fa-headset"></i>{{ $site['support_hours'] }}</li>@endif
          </ul>
        </div>
        <div class="col-lg-5 col-md-4">
          <div class="topbar-right">
            <a href="{{ url('/track') }}" class="topbar-link d-none d-lg-inline-flex"><i class="fa-solid fa-magnifying-glass"></i>Track an order</a>
            <div class="topbar-social">
              @foreach ($site['socials'] as $label => $social)
              <a href="{{ $social['url'] }}" aria-label="{{ $label }}" target="_blank" rel="noopener"><i class="fa-brands {{ $social['icon'] }}"></i></a>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</header>
