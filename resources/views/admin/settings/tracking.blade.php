@extends('admin.settings.layout')

@section('settings_title', 'Tracking & SEO')
@section('settings_sub', 'Analytics tags and the default search and sharing details for every page.')

@php
    $providers = [
        'gtm' => ['Google Tag Manager', 'Container ID', 'GTM-XXXXXXX', 'Loads every tag you manage in GTM. If GA4 or the Pixel are already in your container, leave them off below.'],
        'ga4' => ['Google Analytics 4', 'Measurement ID', 'G-XXXXXXXXXX', 'Admin → Data streams → your web stream.'],
        'meta_pixel' => ['Meta (Facebook) Pixel', 'Pixel ID', '123456789012345', 'Events Manager → Data sources.'],
        'clarity' => ['Microsoft Clarity', 'Project ID', 'abcd1234ef', 'Settings → Overview in your Clarity project.'],
    ];
@endphp

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.tracking.update') }}" class="ad-form" enctype="multipart/form-data" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Tracking</h3>
    <p>Tags load on the public website only, and only when the site runs in production.</p>
    @foreach ($providers as $key => [$name, $idLabel, $placeholder, $hint])
      <div class="provider-card">
        @include('admin.settings.partials.switch', ['name' => $key.'_enabled', 'label' => $name, 'checked' => $tracking[$key.'_enabled'], 'attrs' => ['data-show-source' => '']])
        <div class="row g-3 provider-id" data-show-when="{{ $key }}_enabled=1">
          @include('admin.settings.partials.field', ['name' => $key.'_id', 'label' => $idLabel, 'value' => $tracking[$key.'_id'], 'hint' => $hint, 'attrs' => ['placeholder' => $placeholder, 'maxlength' => 40, 'spellcheck' => 'false', 'autocomplete' => 'off']])
        </div>
      </div>
    @endforeach
  </div>

  <div class="ad-form-section">
    <h3>Default SEO</h3>
    <p>Used on pages that don't set their own title, description or image.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'meta_title', 'label' => 'Meta title', 'col' => 'col-12', 'value' => $seo['meta_title'], 'maxCount' => 60, 'hint' => 'About 50–60 characters shows in full on Google.', 'attrs' => ['maxlength' => 120, 'required' => 'required']])
      <div class="col-12">
        <label class="form-label" for="f_meta_description">Meta description <span class="char-count" data-count-for="f_meta_description" data-max="160"></span></label>
        <textarea class="form-control @error('meta_description') is-invalid @enderror" id="f_meta_description" name="meta_description" rows="3" maxlength="320" required>{{ old('meta_description', $seo['meta_description']) }}</textarea>
        @error('meta_description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">About 150–160 characters shows in full.</div>
      </div>
      @include('admin.settings.partials.image', ['name' => 'og_image', 'label' => 'Social sharing image', 'url' => $ogImage, 'accept' => '.png,.jpg,.jpeg,.webp', 'hint' => 'Shown when a page is shared on social media. 1200 × 630 pixels, up to 2 MB.'])
      <div class="col-md-6">
        <label class="form-label" for="f_robots">Search engines</label>
        <select class="form-select @error('robots') is-invalid @enderror" id="f_robots" name="robots">
          @foreach ($robotsOptions as $option)
            <option value="{{ $option }}" @selected(old('robots', $seo['robots']) === $option)>{{ $option }}{{ $option === 'index, follow' ? ' (recommended)' : '' }}</option>
          @endforeach
        </select>
        @error('robots')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">"noindex" asks search engines to keep pages out of results. Account and sign-in pages are always noindex.</div>
      </div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save tracking and SEO</button>
  </div>
</form>
@endsection
