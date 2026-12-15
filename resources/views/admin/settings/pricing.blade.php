@extends('admin.settings.layout')

@section('settings_title', 'Pricing')
@section('settings_sub', 'Rates and fees used for quotes and checkout. All amounts are in US dollars.')

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.pricing.update') }}" class="ad-form" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Translation rates</h3>
    <p>Certified translations are priced per page; standard translations per word, with a minimum order.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'certified_page_rate', 'label' => 'Certified rate', 'value' => $values['certified_page_rate'], 'prefix' => '$', 'suffix' => 'per page', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'standard_word_rate', 'label' => 'Standard rate', 'value' => $values['standard_word_rate'], 'prefix' => '$', 'suffix' => 'per word', 'hint' => 'Up to 4 decimals, e.g. 0.085.', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'standard_minimum', 'label' => 'Standard minimum order', 'value' => $values['standard_minimum'], 'prefix' => '$', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'rush_surcharge_percent', 'label' => 'Rush delivery surcharge', 'type' => 'number', 'value' => $values['rush_surcharge_percent'], 'prefix' => '+', 'suffix' => '%', 'hint' => 'Added to the translation price. 50 = 1.5 × the price.', 'attrs' => ['min' => 0, 'max' => 500, 'step' => 1, 'required' => 'required']])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Add-ons</h3>
    <p>Optional extras the customer can add at checkout.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'notarization_fee', 'label' => 'Notarization', 'value' => $values['notarization_fee'], 'prefix' => '$', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'apostille_fee', 'label' => 'Apostille', 'value' => $values['apostille_fee'], 'prefix' => '$', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Printed copy shipping</h3>
    <p>What the customer pays to receive a signed paper copy, by shipping method.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'printed_copy_shipping_fee', 'label' => 'Priority mail (2 to 3 days)', 'value' => $values['printed_copy_shipping_fee'], 'prefix' => '$', 'col' => 'col-md-4', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'shipping_overnight_fee', 'label' => 'Overnight courier', 'value' => $values['shipping_overnight_fee'], 'prefix' => '$', 'col' => 'col-md-4', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'shipping_international_fee', 'label' => 'International express', 'value' => $values['shipping_international_fee'], 'prefix' => '$', 'col' => 'col-md-4', 'attrs' => ['inputmode' => 'decimal', 'required' => 'required']])
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save prices</button>
    <span class="form-text m-0">Existing orders keep the price they were charged.</span>
  </div>
</form>
@endsection
