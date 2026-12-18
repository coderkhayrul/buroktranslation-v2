@extends('admin.settings.layout')

@section('settings_title', 'Error pages')
@section('settings_sub', "What visitors see on a {$page->code} error.")

@section('settings_content')
@php $def = fn (string $key): string => 'Default: '.($defaults[$key] ?? '—'); @endphp
<form method="POST" action="{{ route('admin.settings.error-pages.update', $page->code) }}" class="ad-form" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    @include('admin.settings.partials.switch', ['name' => 'is_enabled', 'label' => 'Use this content', 'checked' => $page->is_enabled, 'hint' => 'When off, visitors see the default text below each field instead.'])
  </div>

  <div class="ad-form-section">
    <h3>Text</h3>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'badge', 'label' => 'Badge', 'value' => $page->badge, 'hint' => 'Shown next to the code above the title. '.$def('badge'), 'attrs' => ['maxlength' => 40, 'required' => 'required']])
      <div class="col-md-6">
        <label class="form-label" for="f_icon">Icon</label>
        <select class="form-select @error('icon') is-invalid @enderror" id="f_icon" name="icon">
          @foreach ($icons as $icon => $iconLabel)
          <option value="{{ $icon }}" @selected(old('icon', $page->icon ?? $defaults['icon']) === $icon)>{{ $iconLabel }}</option>
          @endforeach
        </select>
        @error('icon')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        <div class="form-text">Default: {{ $icons[$defaults['icon']] }}. Shown on large screens.</div>
      </div>
      @include('admin.settings.partials.field', ['name' => 'title', 'label' => 'Title', 'value' => $page->title, 'col' => 'col-12', 'hint' => $def('title'), 'maxCount' => 120, 'attrs' => ['maxlength' => 120, 'required' => 'required']])
      <div class="col-12">
        <label class="form-label" for="f_message">Message<span class="char-count" data-count-for="f_message" data-max="500"></span></label>
        <textarea class="form-control @error('message') is-invalid @enderror" id="f_message" name="message" rows="3" maxlength="500" required @error('message') aria-invalid="true" aria-describedby="f_message_error" @enderror>{{ old('message', $page->message) }}</textarea>
        @error('message')<div class="invalid-feedback d-block" id="f_message_error">{{ $message }}</div>@enderror
        <div class="form-text">{{ $def('message') }}</div>
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Buttons</h3>
    <p>Links can be a site path (/order) or a full https:// address.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'primary_label', 'label' => 'Main button label', 'value' => $page->primary_label, 'hint' => $def('primary_label'), 'attrs' => ['maxlength' => 40, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'primary_url', 'label' => 'Main button link', 'value' => $page->primary_url, 'hint' => $def('primary_url'), 'attrs' => ['maxlength' => 255, 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'secondary_label', 'label' => 'Second button label', 'value' => $page->secondary_label, 'optional' => true, 'hint' => 'Leave the label and link blank to hide this button. '.$def('secondary_label'), 'attrs' => ['maxlength' => 40]])
      @include('admin.settings.partials.field', ['name' => 'secondary_url', 'label' => 'Second button link', 'value' => $page->secondary_url, 'optional' => true, 'hint' => $def('secondary_url'), 'attrs' => ['maxlength' => 255]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Support contact</h3>
    @include('admin.settings.partials.switch', ['name' => 'show_support', 'label' => 'Show phone and email', 'checked' => $page->show_support, 'hint' => 'The support phone and email from General settings.'])
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save changes</button>
    <a href="{{ route('admin.settings.error-pages.index') }}" class="btn btn-ghost-ad">Back to error pages</a>
    @if ($page->editor)<span class="form-text m-0 ms-auto">Last edited by {{ $page->editor->name }}, {{ $page->updated_at->diffForHumans() }}</span>@endif
  </div>
</form>
@endsection
