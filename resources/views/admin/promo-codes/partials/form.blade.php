{{-- Shared promo code form. Expects $promoCode (unsaved when creating). --}}
@php
    $editing = $promoCode->exists;
    $tz = config('app.display_timezone', 'UTC');
    $type = old('discount_type', $promoCode->discount_type?->value ?? 'percent');
    $localDate = fn ($date): ?string => $date?->timezone($tz)->format('Y-m-d\TH:i');
@endphp
<form method="POST" action="{{ $editing ? route('admin.promo-codes.update', $promoCode) : route('admin.promo-codes.store') }}" class="ad-form" novalidate>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="ad-form-section">
    <h3>Code</h3>
    <p>What customers type at checkout. Saved in capitals; customers can type it either way.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'code', 'label' => 'Code', 'value' => $promoCode->code, 'attrs' => ['maxlength' => 40, 'required' => 'required', 'spellcheck' => 'false', 'autocomplete' => 'off', 'placeholder' => 'WELCOME10', 'style' => 'text-transform:uppercase']])
      @include('admin.settings.partials.field', ['name' => 'description', 'label' => 'Note for admins', 'value' => $promoCode->description, 'optional' => true, 'attrs' => ['maxlength' => 255, 'placeholder' => 'e.g. Newsletter, spring campaign']])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Discount</h3>
    <p>Taken off the order subtotal, including add-ons. A discount never makes an order cost less than $0.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="f_discount_type">Type</label>
        <select class="form-select @error('discount_type') is-invalid @enderror" id="f_discount_type" name="discount_type" data-show-source>
          @foreach (\App\Enums\DiscountType::cases() as $case)
            <option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case === \App\Enums\DiscountType::Percent ? 'Percentage off' : 'Fixed amount off' }}</option>
          @endforeach
        </select>
        @error('discount_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'discount_value', 'label' => 'Discount', 'type' => 'number', 'value' => $promoCode->discount_value, 'hint' => 'A percentage (up to 100) for "Percentage off", or dollars for "Fixed amount off".', 'attrs' => ['min' => '0.01', 'step' => '0.01', 'required' => 'required']])
      @include('admin.settings.partials.field', ['name' => 'min_subtotal', 'label' => 'Minimum order', 'type' => 'number', 'value' => $promoCode->min_subtotal, 'optional' => true, 'prefix' => '$', 'hint' => 'The code only works on orders of at least this amount.', 'attrs' => ['min' => 0, 'step' => '0.01']])
      <div class="col-md-6" data-show-when="discount_type=percent">
        @include('admin.settings.partials.field', ['name' => 'max_discount', 'label' => 'Largest discount', 'col' => 'p-0', 'type' => 'number', 'value' => $promoCode->max_discount, 'optional' => true, 'prefix' => '$', 'hint' => 'Caps the percentage on big orders.', 'attrs' => ['min' => '0.01', 'step' => '0.01']])
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Limits</h3>
    <p>Times are in {{ $tz }}. Leave blank for no limit.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'starts_at', 'label' => 'Starts', 'type' => 'datetime-local', 'value' => $localDate($promoCode->starts_at), 'optional' => true])
      @include('admin.settings.partials.field', ['name' => 'expires_at', 'label' => 'Ends', 'type' => 'datetime-local', 'value' => $localDate($promoCode->expires_at), 'optional' => true])
      @include('admin.settings.partials.field', ['name' => 'max_redemptions', 'label' => 'Total uses allowed', 'type' => 'number', 'value' => $promoCode->max_redemptions, 'optional' => true, 'hint' => $editing ? 'Used '.number_format($promoCode->redemptions_count).' times so far.' : 'Counted on paid orders.', 'attrs' => ['min' => 1, 'step' => 1]])
      <div class="col-md-6">@include('admin.settings.partials.switch', ['name' => 'is_active', 'label' => 'Active', 'checked' => $promoCode->is_active, 'hint' => 'Off: the code is refused at checkout.', 'class' => 'h-100'])</div>
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save promo code' : 'Create promo code' }}</button>
    <a href="{{ route('admin.promo-codes.index') }}" class="btn btn-ghost-ad">Cancel</a>
  </div>
</form>
