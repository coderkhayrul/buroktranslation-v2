@extends('layouts.linguist')

@section('title', 'Profile & availability')

@php
    $pairs = $linguist->languagePairs->map(fn ($p) => ['source_language_id' => $p->source_language_id, 'target_language_id' => $p->target_language_id])->all();
@endphp

@section('content')
  @include('linguist.partials.page-head', [
      'title' => 'Profile & availability',
      'sub' => $linguist->email,
      'crumbs' => ['Profile' => null],
  ])

  <div class="row g-3 g-xl-4">
    <div class="col-xl-8">
      <section class="ad-card h-auto">
        <form method="POST" action="{{ route('linguist.profile.update') }}" class="ad-form" novalidate>
          @csrf
          @method('PUT')

          <div class="ad-form-section">
            <h3>Language pairs</h3>
            <p>We only offer you work in these pairs.</p>
            @include('admin.linguists.partials.pairs', ['pairs' => $pairs, 'languages' => $languages])
          </div>

          <div class="ad-form-section">
            <h3>Capacity and contact</h3>
            <div class="row g-3">
              @include('admin.settings.partials.field', ['name' => 'weekly_capacity_pages', 'label' => 'Weekly capacity', 'type' => 'number', 'value' => $linguist->weekly_capacity_pages, 'suffix' => 'pages', 'hint' => 'How many pages you can translate in a week. '.config('documents.words_per_page').' words count as one page.', 'attrs' => ['min' => 0, 'max' => 2000, 'step' => 1, 'required' => 'required']])
              @include('admin.settings.partials.field', ['name' => 'phone', 'label' => 'Phone or WhatsApp', 'type' => 'tel', 'value' => $linguist->phone, 'optional' => true, 'attrs' => ['maxlength' => 30, 'autocomplete' => 'tel']])
            </div>
          </div>

          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save profile</button></div>
        </form>
      </section>
    </div>

    <div class="col-xl-4">
      <section class="ad-card h-auto" aria-labelledby="pfAvail">
        <div class="ad-card-head p-0 mb-1"><h2 id="pfAvail">Availability</h2></div>
        <p class="ad-card-sub mb-3">When you're away, we don't send you new offers. Work you already accepted is not affected.</p>
        <form method="POST" action="{{ route('linguist.availability') }}">
          @csrf
          <input type="hidden" name="is_available" value="{{ $linguist->is_available ? 0 : 1 }}">
          <p class="mb-3"><span class="status {{ $linguist->is_available ? 's-done' : 's-off' }}"><i class="fa-solid fa-circle fa-2xs"></i>{{ $linguist->is_available ? 'Available for work' : 'Away' }}</span></p>
          <button type="submit" class="btn {{ $linguist->is_available ? 'btn-ghost-ad' : 'btn-brand' }}">{{ $linguist->is_available ? 'Go away' : 'Become available' }}</button>
        </form>
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="pfLoad">
        <div class="ad-card-head p-0 mb-3"><h2 id="pfLoad">This week</h2></div>
        @include('linguist.partials.capacity', ['load' => $load])
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="pfAccount">
        <div class="ad-card-head p-0 mb-3"><h2 id="pfAccount">Account</h2></div>
        <ul class="sys-list list-unstyled">
          <li><span>Name</span><span class="text-end">{{ $linguist->fullName() }}</span></li>
          <li><span>Specializations</span><span class="text-end">{{ \App\Enums\Specialization::labels($linguist->specializations) ?: '—' }}</span></li>
          <li><span>NDA</span><span class="text-end">{{ $linguist->hasSignedNda() ? 'Signed' : 'Not on file' }}</span></li>
        </ul>
        <p class="form-text mb-0 mt-2">To change your name, email or rates, email <a href="mailto:linguists@buroktranslation.com">linguists@buroktranslation.com</a>.</p>
      </section>
    </div>
  </div>
@endsection
