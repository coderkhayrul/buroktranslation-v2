@extends('layouts.admin')

@section('title', 'Edit '.$linguist->fullName())

@php
    $pairs = $linguist->languagePairs->map(fn ($p) => ['source_language_id' => $p->source_language_id, 'target_language_id' => $p->target_language_id])->all();
    $chosen = old('specializations', $linguist->specializations ?? []);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $linguist->fullName(),
      'sub' => $linguist->email,
      'crumbs' => ['Linguists' => route('admin.linguists.index'), $linguist->fullName() => route('admin.linguists.show', $linguist), 'Edit' => null],
  ])

  <section class="ad-card">
    <form method="POST" action="{{ route('admin.linguists.update', $linguist) }}" class="ad-form" novalidate>
      @csrf
      @method('PUT')

      <div class="ad-form-section">
        <h3>Details</h3>
        <p>The email is the sign-in name and can't be changed here.</p>
        <div class="row g-3">
          @include('admin.settings.partials.field', ['name' => 'first_name', 'label' => 'First name', 'value' => $linguist->first_name, 'attrs' => ['maxlength' => 100, 'required' => 'required']])
          @include('admin.settings.partials.field', ['name' => 'last_name', 'label' => 'Last name', 'value' => $linguist->last_name, 'optional' => true, 'attrs' => ['maxlength' => 100]])
          @include('admin.settings.partials.field', ['name' => 'phone', 'label' => 'Phone or WhatsApp', 'value' => $linguist->phone, 'optional' => true, 'type' => 'tel', 'attrs' => ['maxlength' => 30]])
          @include('admin.settings.partials.field', ['name' => 'country', 'label' => 'Country', 'value' => $linguist->country, 'optional' => true, 'attrs' => ['maxlength' => 60]])
        </div>
      </div>

      <div class="ad-form-section">
        <h3>Language pairs</h3>
        <p>Only linguists with the matching pair can be assigned an order.</p>
        @include('admin.linguists.partials.pairs', ['pairs' => $pairs, 'languages' => $languages])
      </div>

      <div class="ad-form-section">
        <h3>Specializations</h3>
        <div class="d-flex flex-wrap gap-3">
          @foreach ($specializations as $spec)
            <div class="form-check">
              <input class="form-check-input" type="checkbox" name="specializations[]" value="{{ $spec->value }}" id="spec_{{ $spec->value }}" @checked(in_array($spec->value, $chosen, true))>
              <label class="form-check-label" for="spec_{{ $spec->value }}">{{ $spec->label() }}</label>
            </div>
          @endforeach
        </div>
      </div>

      <div class="ad-form-section">
        <h3>Capacity and pay</h3>
        <p>Pay is per page for certified orders and per word for standard ones. Each assignment keeps the rate it was given.</p>
        <div class="row g-3">
          @include('admin.settings.partials.field', ['name' => 'weekly_capacity_pages', 'label' => 'Weekly capacity', 'type' => 'number', 'value' => $linguist->weekly_capacity_pages, 'suffix' => 'pages', 'hint' => 'Word jobs count as '.config('documents.words_per_page').' words per page.', 'attrs' => ['min' => 0, 'max' => 2000, 'step' => 1]])
          <div class="col-md-6"></div>
          @include('admin.settings.partials.field', ['name' => 'page_rate', 'label' => 'Per page', 'type' => 'number', 'value' => $linguist->page_rate_micros ? \App\Services\Pricing\Money::formatRate($linguist->page_rate_micros) : null, 'prefix' => '$', 'optional' => true, 'attrs' => ['min' => 0, 'step' => '0.01']])
          @include('admin.settings.partials.field', ['name' => 'word_rate', 'label' => 'Per word', 'type' => 'number', 'value' => $linguist->word_rate_micros ? \App\Services\Pricing\Money::formatRate($linguist->word_rate_micros) : null, 'prefix' => '$', 'optional' => true, 'hint' => 'Up to 4 decimals, e.g. 0.045', 'attrs' => ['min' => 0, 'step' => '0.0001']])
        </div>
      </div>

      <div class="ad-form-section">
        <h3>NDA and availability</h3>
        <div class="row g-3">
          <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'nda_signed', 'label' => 'NDA signed', 'checked' => $linguist->hasSignedNda(), 'hint' => $linguist->nda_signed_at ? 'Signed '.$linguist->nda_signed_at->timezone(config('app.display_timezone'))->format('M j, Y') : 'Tick once the signed NDA is on file.', 'class' => 'h-100'])</div>
          <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_available', 'label' => 'Available for work', 'checked' => $linguist->is_available, 'hint' => 'The linguist can also switch this in their portal.', 'class' => 'h-100'])</div>
        </div>
      </div>

      <div class="ad-form-actions">
        <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save linguist</button>
        <a href="{{ route('admin.linguists.show', $linguist) }}" class="btn btn-ghost-ad">Cancel</a>
      </div>
    </form>
  </section>
@endsection
