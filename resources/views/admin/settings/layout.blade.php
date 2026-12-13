@extends('layouts.admin')

{{-- Shared shell for System -> Settings. Children set settings_title, settings_sub and settings_content. --}}
@php
    // Inline @section values arrive already escaped; decode once so {{ }} below doesn't escape twice.
    $settingsTitle = html_entity_decode(trim($__env->yieldContent('settings_title')), ENT_QUOTES);
@endphp
@section('title', $settingsTitle.' settings')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Settings',
      'sub' => 'Site details, prices, messaging and tracking. Changes apply as soon as you save.',
      'crumbs' => ['Settings' => route('admin.settings.general.edit'), $settingsTitle => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="settingsTitle">
    @include('admin.settings.partials.nav')

    <div class="settings-body">
      <div class="ad-card-head p-0">
        <div>
          <h2 id="settingsTitle">@yield('settings_title')</h2>
          <p class="ad-card-sub">@yield('settings_sub')</p>
        </div>
      </div>

      @if (session('test_error'))
        <div class="ad-flash error mb-3" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>{{ session('test_error') }}</p></div>
      @endif
      @if ($errors->any())
        <div class="ad-flash error mb-3" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>Please fix the highlighted {{ Str::plural('field', $errors->count()) }}.</p></div>
      @endif

      @yield('settings_content')
    </div>
  </section>
@endsection
