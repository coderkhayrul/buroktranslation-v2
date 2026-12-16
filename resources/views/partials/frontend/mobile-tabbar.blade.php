@php
    // On the home page the tab bar and sheet scroll to in-page sections; elsewhere they link back to them.
    $onHome = request()->is('/');
    $home = $onHome ? '' : url('/');
@endphp
<nav class="app-tabbar d-md-none" aria-label="Quick navigation">
  @if ($onHome)
  <a href="#home" class="tab-item active" data-spy="#home"><i class="fa-solid fa-house"></i><span>Home</span></a>
  <button type="button" class="tab-item" data-spy="#services" data-bs-toggle="offcanvas" data-bs-target="#servicesSheet" aria-controls="servicesSheet"><i class="fa-solid fa-layer-group"></i><span>Services</span></button>
  @else
  <a href="{{ url('/') }}" class="tab-item"><i class="fa-solid fa-house"></i><span>Home</span></a>
  <button type="button" class="tab-item" data-bs-toggle="offcanvas" data-bs-target="#servicesSheet" aria-controls="servicesSheet"><i class="fa-solid fa-layer-group"></i><span>Services</span></button>
  @endif
  <a href="{{ url('/order') }}" class="tab-item tab-fab" aria-label="Start an order"><span class="fab-circle"><i class="fa-solid fa-plus"></i></span><span>Order</span></a>
  @if ($onHome)
  <a href="#languages" class="tab-item" data-spy="#languages"><i class="fa-solid fa-language"></i><span>Languages</span></a>
  @else
  <a href="{{ url('/') }}#languages" class="tab-item"><i class="fa-solid fa-language"></i><span>Languages</span></a>
  @endif
  <button type="button" class="tab-item" data-bs-toggle="offcanvas" data-bs-target="#navMenu" aria-controls="navMenu"><i class="fa-solid fa-bars"></i><span>Menu</span></button>
</nav>

<!-- Services bottom sheet (opens from the tab bar on phones) -->
<div class="offcanvas offcanvas-bottom service-sheet d-md-none" tabindex="-1" id="servicesSheet" aria-labelledby="servicesSheetLabel">
  <div class="sheet-handle" aria-hidden="true"><span></span></div>
  <div class="offcanvas-header">
    <div>
      <h5 class="offcanvas-title" id="servicesSheetLabel">Our services</h5>
      <small>Pick what you need to translate</small>
    </div>
    <button type="button" class="drawer-close" data-bs-dismiss="offcanvas" aria-label="Close services"><i class="fa-solid fa-xmark"></i></button>
  </div>
  <div class="offcanvas-body">
    <ul class="sheet-list list-unstyled mb-0">
      <li><a href="{{ url('/certified') }}" class="sheet-item">
        <span class="sheet-icon sheet-icon-brand"><i class="fa-solid fa-stamp"></i></span>
        <span class="sheet-text"><strong>Certified translation</strong><small>Official, signed, accepted by USCIS</small></span>
        <span class="sheet-price">{{ $prices['certified'] }}<small>/page</small></span>
      </a></li>
      <li><a href="{{ url('/standard') }}" class="sheet-item">
        <span class="sheet-icon"><i class="fa-solid fa-file-pen"></i></span>
        <span class="sheet-text"><strong>Standard translation</strong><small>Editable Word file, any purpose</small></span>
        <span class="sheet-price">{{ $prices['standard'] }}<small>/word</small></span>
      </a></li>
      <li><a href="{{ $home }}#quote" class="sheet-item">
        <span class="sheet-icon"><i class="fa-solid fa-certificate"></i></span>
        <span class="sheet-text"><strong>Notarization &amp; apostille</strong><small>Add-ons for courts and embassies</small></span>
        <span class="sheet-price">+{{ $prices['notarization'] }}</span>
      </a></li>
      <li><a href="{{ $home }}#quote" class="sheet-item">
        <span class="sheet-icon"><i class="fa-solid fa-bolt"></i></span>
        <span class="sheet-text"><strong>Rush delivery</strong><small>Ready in 12 hours</small></span>
        <span class="sheet-price">+{{ $prices['rush_percent'] }}%</span>
      </a></li>
      <li><a href="{{ $home }}#documents" class="sheet-item">
        <span class="sheet-icon"><i class="fa-solid fa-folder-open"></i></span>
        <span class="sheet-text"><strong>Document types</strong><small>Birth certificates, diplomas, bank statements</small></span>
        <i class="fa-solid fa-chevron-right sheet-chevron"></i>
      </a></li>
      @feature('business_accounts') {{-- switched off: config/features.php --}}
      <li><a href="{{ url('/contact') }}" class="sheet-item">
        <span class="sheet-icon"><i class="fa-solid fa-building"></i></span>
        <span class="sheet-text"><strong>Business accounts</strong><small>Team billing and volume pricing</small></span>
        <i class="fa-solid fa-chevron-right sheet-chevron"></i>
      </a></li>
      @endfeature
    </ul>
    <a href="{{ $home }}#quote" class="btn btn-brand w-100 sheet-cta">Get a free quote</a>
  </div>
</div>
