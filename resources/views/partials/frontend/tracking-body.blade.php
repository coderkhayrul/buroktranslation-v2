@php
    $gtmId = config('services.tracking.gtm_id');
    $pixelId = config('services.tracking.meta_pixel_id');
@endphp
@if (app()->isProduction())
  @if ($gtmId)
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ urlencode($gtmId) }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
  @endif
  @if ($pixelId)
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id={{ urlencode($pixelId) }}&ev=PageView&noscript=1"></noscript>
  @endif
@endif
