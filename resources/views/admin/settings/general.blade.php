@extends('admin.settings.layout')

@section('settings_title', 'General')
@section('settings_sub', 'Your brand, contact details and links shown across the website.')

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.general.update') }}" class="ad-form" enctype="multipart/form-data" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Brand</h3>
    <p>Used in page titles, emails and the website header.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'site_name', 'label' => 'Site name', 'value' => $values['site_name'], 'attrs' => ['maxlength' => 80, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'tagline', 'label' => 'Tagline', 'value' => $values['tagline'], 'optional' => true, 'attrs' => ['maxlength' => 160]])
      @include('admin.settings.partials.image', ['name' => 'logo', 'label' => 'Logo', 'url' => $images['logo'], 'accept' => '.png,.jpg,.jpeg,.webp', 'hint' => 'Square works best. PNG, JPG or WebP, up to 1 MB. Replaces the built-in mark in the header.'])
      @include('admin.settings.partials.image', ['name' => 'logo_light', 'label' => 'Logo for dark backgrounds', 'url' => $images['logo_light'], 'accept' => '.png,.jpg,.jpeg,.webp', 'dark' => true, 'hint' => 'Used in the footer. Falls back to the logo above.'])
      @include('admin.settings.partials.image', ['name' => 'favicon', 'label' => 'Favicon', 'url' => $images['favicon'], 'accept' => '.png,.ico', 'hint' => 'Browser tab icon. PNG (512 × 512) or ICO, up to 512 KB.'])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Contact</h3>
    <p>Shown in the top bar, the mobile menu and the footer.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'support_phone', 'label' => 'Support phone', 'type' => 'tel', 'value' => $values['support_phone'], 'optional' => true, 'attrs' => ['maxlength' => 25, 'placeholder' => '+1 (800) 555-0199']])
      @include('admin.settings.partials.field', ['name' => 'support_email', 'label' => 'Support email', 'type' => 'email', 'value' => $values['support_email'], 'optional' => true, 'attrs' => ['maxlength' => 255]])
      @include('admin.settings.partials.field', ['name' => 'support_hours', 'label' => 'Support hours text', 'value' => $values['support_hours'], 'optional' => true, 'hint' => 'For example "Support open 24/7".', 'attrs' => ['maxlength' => 60]])
      @include('admin.settings.partials.field', ['name' => 'office_address', 'label' => 'Office address', 'value' => $values['office_address'], 'optional' => true, 'attrs' => ['maxlength' => 255]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Social links</h3>
    <p>Leave a link blank to hide its icon.</p>
    <div class="row g-3">
      @foreach (['social_facebook' => 'Facebook', 'social_linkedin' => 'LinkedIn', 'social_x' => 'X (Twitter)', 'social_instagram' => 'Instagram'] as $key => $label)
        @include('admin.settings.partials.field', ['name' => $key, 'label' => $label, 'type' => 'url', 'value' => $values[$key], 'optional' => true, 'attrs' => ['maxlength' => 255, 'placeholder' => 'https://']])
      @endforeach
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Footer</h3>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'footer_copyright', 'label' => 'Copyright text', 'col' => 'col-12', 'value' => $values['footer_copyright'], 'optional' => true, 'prefix' => '© '.now()->year, 'attrs' => ['maxlength' => 160]])
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save changes</button>
  </div>
</form>
@endsection
