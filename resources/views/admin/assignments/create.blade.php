@extends('layouts.admin')

@section('title', 'New assignment')

@php
    $chosenLinguist = (int) old('linguist_id', request('linguist'));
    $fileTypes = implode(',', array_map(fn ($e) => '.'.$e, array_keys(config('documents.types'))));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New assignment',
      'sub' => 'Offer an order to a linguist. They accept or decline it in their portal.',
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Assignments' => route('admin.assignments.index'), 'New' => null],
  ])

  @include('admin.partials.flash', ['keys' => ['assignment', 'linguist']])

  <section class="ad-card">
    <form method="POST" action="{{ route('admin.assignments.store') }}" enctype="multipart/form-data" class="ad-form" novalidate data-busy>
      @csrf

      <div class="ad-form-section">
        <h3>Order and linguist</h3>
        <p>Only approved linguists are listed. Pay is per page for certified orders and per word for standard ones.</p>
        <div class="row g-3">
          @include('admin.settings.partials.field', ['name' => 'order', 'label' => 'Order number', 'value' => $order?->number, 'hint' => $order ? $order->customer_name.' · '.$order->service_type->label().' · '.$order->quantity.' '.\Illuminate\Support\Str::plural($order->service_type->unit(), $order->quantity) : 'For example BT-10042', 'attrs' => ['maxlength' => 20, 'required' => 'required', 'autocomplete' => 'off']])
          <div class="col-md-6">
            <label class="form-label" for="f_linguist_id">Linguist</label>
            <select class="form-select @error('linguist_id') is-invalid @enderror" id="f_linguist_id" name="linguist_id" required>
              <option value="">Choose a linguist</option>
              @foreach ($linguists as $l)
                @php $load = $loads[$l->id]; @endphp
                <option value="{{ $l->id }}" @selected($chosenLinguist === $l->id)>{{ $l->fullName() }} · {{ $l->is_available ? 'available' : 'away' }} · {{ $load['used'] }}/{{ $load['capacity'] ?: '—' }} pages this week{{ $l->hasSignedNda() ? '' : ' · no NDA' }}</option>
              @endforeach
            </select>
            @error('linguist_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="form-text">The linguist must have the language pair below.</div>
          </div>
        </div>
      </div>

      <div class="ad-form-section">
        <h3>Work</h3>
        <div class="row g-3">
          @foreach (['source_language_id' => 'From', 'target_language_id' => 'Into'] as $field => $label)
          <div class="col-md-6">
            <label class="form-label" for="f_{{ $field }}">{{ $label }}</label>
            <select class="form-select @error($field) is-invalid @enderror" id="f_{{ $field }}" name="{{ $field }}" required>
              <option value="">Language</option>
              @foreach ($languages as $language)<option value="{{ $language->id }}" @selected((int) old($field) === $language->id)>{{ $language->name_en }}</option>@endforeach
            </select>
            @error($field)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          </div>
          @endforeach
          @include('admin.settings.partials.field', ['name' => 'units', 'label' => 'Pages or words', 'type' => 'number', 'value' => $order?->quantity, 'hint' => 'Pages for certified orders, words for standard ones.', 'attrs' => ['min' => 1, 'step' => 1, 'required' => 'required']])
          @include('admin.settings.partials.field', ['name' => 'rate', 'label' => 'Rate per unit', 'type' => 'number', 'prefix' => '$', 'optional' => true, 'hint' => 'Leave empty to use the linguist\'s own rate.', 'attrs' => ['min' => 0, 'step' => '0.0001']])
          @include('admin.settings.partials.field', ['name' => 'due_at', 'label' => 'Deadline', 'type' => 'datetime-local', 'hint' => 'In '.config('app.display_timezone').' time.', 'attrs' => ['required' => 'required']])
          <div class="col-12">
            <label class="form-label" for="f_instructions">Instructions<span class="opt">optional</span></label>
            <textarea class="form-control @error('instructions') is-invalid @enderror" id="f_instructions" name="instructions" rows="3" maxlength="2000">{{ old('instructions') }}</textarea>
            @error('instructions')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          </div>
        </div>
      </div>

      <div class="ad-form-section">
        <h3>Source files</h3>
        <p>Stored privately. Only linguists working on this order can download them.</p>
        <input type="file" class="form-control @error('source_files') is-invalid @enderror @error('source_files.*') is-invalid @enderror" name="source_files[]" id="f_source_files" multiple accept="{{ $fileTypes }}" aria-label="Source files">
        @error('source_files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        @foreach ($errors->get('source_files.*') as $messages)<div class="invalid-feedback d-block">{{ $messages[0] }}</div>@break @endforeach
        <div class="form-text">PDF, JPG, PNG or Word, up to {{ (int) (config('documents.max_upload_kb') / 1024) }} MB each. You can add more later.</div>
      </div>

      <div class="ad-form-actions">
        <button type="submit" class="btn btn-brand"><i class="fa-solid fa-paper-plane"></i>Send offer</button>
        <a href="{{ route('admin.assignments.index') }}" class="btn btn-ghost-ad">Cancel</a>
      </div>
    </form>
  </section>
@endsection
