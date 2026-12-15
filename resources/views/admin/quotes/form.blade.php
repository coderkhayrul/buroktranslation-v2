@extends('layouts.admin')

@php
    $editing = $quote->exists;
    $field = 'admin.settings.partials.field';
    $rows = old('lines', $quote->lines ? array_map(fn ($l) => ['label' => $l['label'], 'amount' => \App\Services\Pricing\Money::format((int) $l['amount_cents'])], $quote->lines) : [['label' => '', 'amount' => '']]);
    $rows = $rows === [] ? [['label' => '', 'amount' => '']] : array_values($rows);
    $langOptions = function (string $name) use ($languages, $quote): string {
        $selected = (string) old($name, $quote->{$name});
        $html = '<option value="">Choose a language</option>';
        foreach ($languages as $language) {
            $html .= '<option value="'.$language->id.'"'.((string) $language->id === $selected ? ' selected' : '').'>'.e($language->name_en).'</option>';
        }
        return $html;
    };
    $fileTypes = implode(',', array_map(fn ($e) => '.'.$e, array_keys(config('documents.types'))));
@endphp

@section('title', $editing ? 'Edit quote '.$quote->reference : 'New quote')

@section('content')
  @include('admin.partials.page-head', [
      'title' => $editing ? 'Edit quote '.$quote->reference : 'New quote',
      'sub' => 'Price a custom request. The customer gets a private link to accept and pay.',
      'crumbs' => ['Orders' => route('admin.orders.index'), 'Quotes' => route('admin.quotes.index'), ($editing ? $quote->reference : 'New') => null],
  ])

  @include('admin.partials.flash', ['keys' => ['quote']])

  <form method="POST" action="{{ $editing ? route('admin.quotes.update', $quote) : route('admin.quotes.store') }}" enctype="multipart/form-data" class="ad-card h-auto ad-form" novalidate data-busy>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="ad-form-section">
      <h3>Customer</h3>
      <div class="row g-3">
        @include($field, ['name' => 'customer_name', 'label' => 'Full name', 'value' => $quote->customer_name, 'col' => 'col-md-4', 'attrs' => ['required' => 'required', 'maxlength' => 150, 'autocomplete' => 'off']])
        @include($field, ['name' => 'customer_email', 'label' => 'Email', 'type' => 'email', 'value' => $quote->customer_email, 'col' => 'col-md-4', 'attrs' => ['required' => 'required', 'maxlength' => 190, 'autocomplete' => 'off']])
        @include($field, ['name' => 'customer_phone', 'label' => 'Phone', 'type' => 'tel', 'value' => $quote->customer_phone, 'col' => 'col-md-4', 'optional' => true, 'attrs' => ['maxlength' => 30, 'autocomplete' => 'off']])
        <div class="col-12">
          <label class="form-label" for="f_request">What the customer asked for<span class="opt">optional</span></label>
          <textarea class="form-control @error('request') is-invalid @enderror" id="f_request" name="request" rows="3" maxlength="3000">{{ old('request', $quote->request) }}</textarea>
          <div class="form-text">For the team. It is copied to the order as the customer's notes.</div>
        </div>
      </div>
    </div>

    <div class="ad-form-section">
      <h3>Work</h3>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label" for="f_service_type">Service</label>
          <select class="form-select @error('service_type') is-invalid @enderror" id="f_service_type" name="service_type" required>
            @foreach (\App\Enums\ServiceType::cases() as $service)
              <option value="{{ $service->value }}" @selected(old('service_type', $quote->service_type?->value ?? 'certified') === $service->value)>{{ $service->label() }} (per {{ $service->unit() }})</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-4">
          <label class="form-label" for="f_source_language_id">From</label>
          <select class="form-select @error('source_language_id') is-invalid @enderror" id="f_source_language_id" name="source_language_id" required>{!! $langOptions('source_language_id') !!}</select>
          @error('source_language_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
          <label class="form-label" for="f_target_language_id">Into</label>
          <select class="form-select @error('target_language_id') is-invalid @enderror" id="f_target_language_id" name="target_language_id" required>{!! $langOptions('target_language_id') !!}</select>
          @error('target_language_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        @include($field, ['name' => 'quantity', 'label' => 'Pages or words', 'type' => 'number', 'value' => $quote->quantity, 'col' => 'col-md-4', 'hint' => 'Pages for certified, words for standard.', 'attrs' => ['required' => 'required', 'min' => 1]])
        @include($field, ['name' => 'turnaround_hours', 'label' => 'Delivery time', 'type' => 'number', 'value' => $quote->turnaround_hours, 'col' => 'col-md-4', 'suffix' => 'hours', 'hint' => 'From payment to delivery.', 'attrs' => ['required' => 'required', 'min' => 1, 'max' => 720]])
        <div class="col-md-4">
          <label class="form-label" for="f_shipping_method">Printed copy<span class="opt">optional</span></label>
          <select class="form-select @error('shipping_method') is-invalid @enderror" id="f_shipping_method" name="shipping_method">
            <option value="">No printed copy</option>
            @foreach (\App\Enums\ShippingMethod::cases() as $method)
              <option value="{{ $method->value }}" @selected(old('shipping_method', $quote->shipping_method?->value) === $method->value)>{{ $method->label() }}</option>
            @endforeach
          </select>
          <div class="form-text">The customer enters the address when accepting. Add the shipping price as a line.</div>
        </div>
        <div class="col-12 d-flex flex-wrap gap-4">
          @foreach (['rush' => 'Rush', 'notarization' => 'Notarization', 'apostille' => 'Apostille (includes notarization)'] as $flag => $label)
            <div class="form-check">
              <input type="hidden" name="{{ $flag }}" value="0">
              <input class="form-check-input" type="checkbox" name="{{ $flag }}" value="1" id="f_{{ $flag }}" @checked(old($flag, $quote->{$flag}))>
              <label class="form-check-label" for="f_{{ $flag }}">{{ $label }}</label>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="ad-form-section">
      <h3>Price</h3>
      <p>One line per item. The quote total is the sum of the lines.</p>
      @error('lines')<div class="ad-flash error mb-2" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $message }}</p></div>@enderror
      <div data-repeater data-max="20">
        @foreach ($rows as $i => $row)
          <div class="row g-2 align-items-end mb-2" data-repeater-row>
            <div class="col">
              <label class="form-label" for="line_{{ $i }}_label">Item</label>
              <input type="text" class="form-control @error("lines.$i.label") is-invalid @enderror" id="line_{{ $i }}_label" name="lines[{{ $i }}][label]" value="{{ $row['label'] ?? '' }}" maxlength="150" placeholder="e.g. Certified translation, 12 pages">
            </div>
            <div class="col-4 col-md-3">
              <label class="form-label" for="line_{{ $i }}_amount">Amount</label>
              <div class="input-group"><span class="input-group-text">$</span><input type="text" inputmode="decimal" class="form-control @error("lines.$i.amount") is-invalid @enderror" id="line_{{ $i }}_amount" name="lines[{{ $i }}][amount]" value="{{ $row['amount'] ?? '' }}"></div>
            </div>
            <div class="col-auto"><button type="button" class="btn btn-ghost-ad" data-repeater-remove aria-label="Remove this line"><i class="fa-solid fa-trash-can"></i></button></div>
            @if ($errors->has("lines.$i.label") || $errors->has("lines.$i.amount"))
              <div class="col-12"><div class="invalid-feedback d-block">{{ $errors->first("lines.$i.label") ?: $errors->first("lines.$i.amount") }}</div></div>
            @endif
          </div>
        @endforeach
        <template data-repeater-template>
          <div class="row g-2 align-items-end mb-2" data-repeater-row>
            <div class="col">
              <label class="form-label" for="line___INDEX___label">Item</label>
              <input type="text" class="form-control" id="line___INDEX___label" name="lines[__INDEX__][label]" maxlength="150">
            </div>
            <div class="col-4 col-md-3">
              <label class="form-label" for="line___INDEX___amount">Amount</label>
              <div class="input-group"><span class="input-group-text">$</span><input type="text" inputmode="decimal" class="form-control" id="line___INDEX___amount" name="lines[__INDEX__][amount]"></div>
            </div>
            <div class="col-auto"><button type="button" class="btn btn-ghost-ad" data-repeater-remove aria-label="Remove this line"><i class="fa-solid fa-trash-can"></i></button></div>
          </div>
        </template>
        <button type="button" class="btn btn-ghost-ad btn-sm" data-repeater-add><i class="fa-solid fa-plus"></i>Add a line</button>
      </div>
      <div class="row g-3 mt-1">
        @include($field, ['name' => 'valid_until', 'label' => 'Valid until', 'type' => 'date', 'value' => $quote->valid_until?->format('Y-m-d'), 'col' => 'col-md-4', 'attrs' => ['required' => 'required']])
        <div class="col-12">
          <label class="form-label" for="f_message">Message to the customer<span class="opt">optional</span></label>
          <textarea class="form-control @error('message') is-invalid @enderror" id="f_message" name="message" rows="3" maxlength="3000">{{ old('message', $quote->message) }}</textarea>
          <div class="form-text">Shown with the price on the customer's quote page.</div>
        </div>
      </div>
    </div>

    <div class="ad-form-section">
      <h3>Documents</h3>
      <p>The customer's files. They are copied to the order when the quote is accepted.</p>
      @if ($editing && $quote->files->isNotEmpty())
        <ul class="sys-list list-unstyled mb-3">
          @foreach ($quote->files as $file)
            <li><span><i class="fa-solid fa-file-lines me-1"></i>{{ $file->name }}</span><span class="text-end"><a href="{{ route('admin.quote-files.download', $file) }}" class="btn btn-ghost-ad btn-sm" aria-label="Download {{ $file->name }}"><i class="fa-solid fa-download"></i></a></span></li>
          @endforeach
        </ul>
      @endif
      <label class="form-label" for="f_files">Add files<span class="opt">optional</span></label>
      <input type="file" class="form-control @error('files') is-invalid @enderror" id="f_files" name="files[]" multiple accept="{{ $fileTypes }}">
      @error('files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      @foreach ($errors->get('files.*') as $messages)<div class="invalid-feedback d-block">{{ $messages[0] }}</div>@break @endforeach
    </div>

    <div class="ad-form-actions">
      <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save quote' : 'Save draft' }}</button>
      <a href="{{ $editing ? route('admin.quotes.show', $quote) : route('admin.quotes.index') }}" class="btn btn-ghost-ad">Cancel</a>
    </div>
  </form>
@endsection
