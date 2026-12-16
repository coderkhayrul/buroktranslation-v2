@extends('admin.settings.layout')

@section('settings_title', 'Homepage')
@section('settings_sub', 'The hero at the top of the homepage. Leave a field blank to use the default shown under it.')

@section('settings_content')
@php
    // Placeholder help, and the default text under each field (blank saves fall back to it on the website).
    $tokens = 'Use :price for the certified page rate and :languages for the language count.';
    $def = fn (string $key): string => 'Default: '.($defaults[$key] ?? '—');
@endphp
<form method="POST" action="{{ route('admin.settings.homepage.update') }}" class="ad-form" enctype="multipart/form-data" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Headline</h3>
    <p>The first thing visitors read. {{ $tokens }}</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'hero_badge', 'label' => 'Top badge', 'value' => $values['hero_badge'], 'optional' => true, 'col' => 'col-12', 'hint' => 'A short line in a pill above the headline, e.g. "Now with 24-hour delivery". Leave blank to hide it.', 'attrs' => ['maxlength' => 60]])
      @include('admin.settings.partials.field', ['name' => 'hero_title', 'label' => 'Headline', 'value' => $values['hero_title'], 'col' => 'col-12', 'hint' => $def('hero_title'), 'maxCount' => 120, 'attrs' => ['maxlength' => 120, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'hero_highlight', 'label' => 'Highlighted words', 'value' => $values['hero_highlight'], 'optional' => true, 'col' => 'col-12', 'hint' => 'Words from the headline to show in brand green, typed exactly as in the headline.', 'attrs' => ['maxlength' => 60]])
      <div class="col-12">
        <label class="form-label" for="f_hero_lead">Description<span class="char-count" data-count-for="f_hero_lead" data-max="320"></span></label>
        <textarea class="form-control @error('hero_lead') is-invalid @enderror" id="f_hero_lead" name="hero_lead" rows="3" maxlength="320" required @error('hero_lead') aria-invalid="true" aria-describedby="f_hero_lead_error" @enderror>{{ old('hero_lead', $values['hero_lead']) }}</textarea>
        @error('hero_lead')<div class="invalid-feedback d-block" id="f_hero_lead_error">{{ $message }}</div>@enderror
        <div class="form-text">{{ $def('hero_lead') }}</div>
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Buttons</h3>
    <p>Links can be a site path (/order), a homepage section (#quote) or a full https:// address.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'cta_primary_label', 'label' => 'Main button label', 'value' => $values['cta_primary_label'], 'attrs' => ['maxlength' => 40, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'cta_primary_url', 'label' => 'Main button link', 'value' => $values['cta_primary_url'], 'hint' => $def('cta_primary_url'), 'attrs' => ['maxlength' => 255, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'cta_secondary_label', 'label' => 'Second button label', 'value' => $values['cta_secondary_label'], 'optional' => true, 'hint' => 'Leave the label and link blank to hide this button.', 'attrs' => ['maxlength' => 40]])
      @include('admin.settings.partials.field', ['name' => 'cta_secondary_url', 'label' => 'Second button link', 'value' => $values['cta_secondary_url'], 'optional' => true, 'hint' => $def('cta_secondary_url'), 'attrs' => ['maxlength' => 255]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Rating and key points</h3>
    <p>The rating is the average of approved customer reviews, so it is always real. It is hidden while there are no reviews.</p>
    <div class="row g-3">
      <div class="col-md-6">
        @include('admin.settings.partials.switch', ['name' => 'rating_enabled', 'label' => 'Show the review rating', 'checked' => (bool) $values['rating_enabled'], 'hint' => 'Stars, average score and review count above the headline.'])
      </div>
      @include('admin.settings.partials.field', ['name' => 'rating_label', 'label' => 'Review count label', 'value' => $values['rating_label'], 'optional' => true, 'hint' => 'Shown as "4.9 from 120 verified reviews". '.$def('rating_label'), 'attrs' => ['maxlength' => 40]])
      @foreach ([1, 2, 3] as $i)
        @include('admin.settings.partials.field', ['name' => "point_$i", 'label' => "Key point $i", 'value' => $values["point_$i"], 'optional' => true, 'col' => 'col-md-4', 'hint' => $def("point_$i"), 'attrs' => ['maxlength' => 60]])
      @endforeach
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Trust badges</h3>
    <p>The four badges under the hero. Leave a badge's title blank to use its default.</p>
    @foreach ([1, 2, 3, 4] as $i)
    <div class="row g-3 @unless ($loop->first) mt-1 @endunless">
      <div class="col-md-4">
        <label class="form-label" for="f_trust_{{ $i }}_icon">Badge {{ $i }} icon</label>
        <select class="form-select @error("trust_{$i}_icon") is-invalid @enderror" id="f_trust_{{ $i }}_icon" name="trust_{{ $i }}_icon">
          @foreach ($icons as $icon => $iconLabel)
          <option value="{{ $icon }}" @selected(old("trust_{$i}_icon", $values["trust_{$i}_icon"] ?: $defaults["trust_{$i}_icon"]) === $icon)>{{ $iconLabel }}</option>
          @endforeach
        </select>
        @error("trust_{$i}_icon")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => "trust_{$i}_title", 'label' => "Badge $i title", 'value' => $values["trust_{$i}_title"], 'optional' => true, 'col' => 'col-md-4', 'hint' => $def("trust_{$i}_title"), 'attrs' => ['maxlength' => 40]])
      @include('admin.settings.partials.field', ['name' => "trust_{$i}_text", 'label' => "Badge $i text", 'value' => $values["trust_{$i}_text"], 'optional' => true, 'col' => 'col-md-4', 'hint' => $def("trust_{$i}_text"), 'attrs' => ['maxlength' => 40]])
    </div>
    @endforeach
  </div>

  <div class="ad-form-section">
    <h3>Hero image</h3>
    <p>Without an image the hero shows the animated document preview.</p>
    <div class="row g-3">
      @include('admin.settings.partials.image', ['name' => 'hero_image', 'label' => 'Hero image', 'url' => $heroImage, 'accept' => '.png,.jpg,.jpeg,.webp', 'hint' => 'Replaces the animated preview. PNG, JPG or WebP, 400 × 300 to 3000 × 3000 pixels, up to 2 MB.'])
      @include('admin.settings.partials.field', ['name' => 'hero_image_alt', 'label' => 'Image description', 'value' => $values['hero_image_alt'], 'optional' => true, 'hint' => 'For screen readers, e.g. "A translator checking a certified birth certificate".', 'attrs' => ['maxlength' => 150]])
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save changes</button>
    <a href="{{ route('home') }}" class="btn btn-ghost-ad" target="_blank" rel="noopener"><i class="fa-solid fa-arrow-up-right-from-square"></i>View homepage</a>
  </div>
</form>
@endsection
