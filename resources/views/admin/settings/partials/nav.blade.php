@php
    $sections = [
        'general' => ['General', 'admin.settings.general.*'],
        'homepage' => ['Homepage', 'admin.settings.homepage.*'],
        'pricing' => ['Pricing', 'admin.settings.pricing.*'],
        'mail' => ['Email (SMTP)', 'admin.settings.mail.*'],
        'sms' => ['SMS', 'admin.settings.sms.*'],
        'payments' => ['Payment gateways', 'admin.settings.payments.*'],
        'tracking' => ['Tracking & SEO', 'admin.settings.tracking.*'],
        'email-templates' => ['Email templates', 'admin.settings.email-templates.*'],
        'error-pages' => ['Error pages', 'admin.settings.error-pages.*'],
        'notifications' => ['Notifications', 'admin.settings.notifications.*'],
    ];
@endphp
<nav class="tabs-line pad" aria-label="Settings sections">
  @foreach ($sections as $section => [$label, $pattern])
    @php $active = request()->routeIs($pattern); @endphp
    <a href="{{ in_array($section, ['email-templates', 'error-pages'], true) ? route("admin.settings.$section.index") : route("admin.settings.$section.edit") }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
</nav>
