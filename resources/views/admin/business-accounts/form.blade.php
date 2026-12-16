@extends('layouts.admin')

@php
    $editing = $account->exists;
    $field = 'admin.settings.partials.field';
    $money = \App\Services\Pricing\Money::class;
@endphp

@section('title', $editing ? 'Edit '.$account->name : 'New business account')

@section('content')
  @include('admin.partials.page-head', [
      'title' => $editing ? 'Edit '.$account->name : 'New business account',
      'sub' => 'Company details for invoices, the team size, rates and payment terms.',
      'crumbs' => ['Customers' => route('admin.customers.index'), 'Business accounts' => route('admin.business-accounts.index'), ($editing ? $account->name : 'New') => null],
  ])

  @include('admin.partials.flash', ['keys' => ['owner_email']])

  <form method="POST" action="{{ $editing ? route('admin.business-accounts.update', $account) : route('admin.business-accounts.store') }}" class="ad-card h-auto ad-form" novalidate data-busy>
    @csrf
    @if ($editing) @method('PUT') @endif

    <div class="ad-form-section">
      <h3>Company</h3>
      <div class="row g-3">
        @unless ($editing)
        @include($field, ['name' => 'owner_email', 'label' => 'Owner’s email', 'type' => 'email', 'col' => 'col-md-6', 'hint' => 'An existing customer account. They become the owner and can invite their team.', 'attrs' => ['required' => 'required', 'maxlength' => 190, 'autocomplete' => 'off']])
        <div class="col-md-6"></div>
        @endunless
        @include($field, ['name' => 'name', 'label' => 'Company name', 'value' => $account->name, 'attrs' => ['required' => 'required', 'maxlength' => 150]])
        @include($field, ['name' => 'billing_email', 'label' => 'Billing email', 'type' => 'email', 'value' => $account->billing_email, 'hint' => 'Invoices and payment links go here.', 'attrs' => ['required' => 'required', 'maxlength' => 190]])
        @include($field, ['name' => 'phone', 'label' => 'Phone', 'type' => 'tel', 'value' => $account->phone, 'col' => 'col-md-4', 'optional' => true, 'attrs' => ['maxlength' => 40]])
        @include($field, ['name' => 'tax_id', 'label' => 'Tax ID', 'value' => $account->tax_id, 'col' => 'col-md-4', 'optional' => true, 'hint' => 'Printed on invoices.', 'attrs' => ['maxlength' => 60]])
        <div class="col-md-4"></div>
        @include($field, ['name' => 'address_line', 'label' => 'Address', 'value' => $account->address_line, 'col' => 'col-md-6', 'optional' => true, 'attrs' => ['maxlength' => 190]])
        @include($field, ['name' => 'city', 'label' => 'City', 'value' => $account->city, 'col' => 'col-md-2', 'optional' => true, 'attrs' => ['maxlength' => 100]])
        @include($field, ['name' => 'postal_code', 'label' => 'Postal code', 'value' => $account->postal_code, 'col' => 'col-md-2', 'optional' => true, 'attrs' => ['maxlength' => 30]])
        @include($field, ['name' => 'country', 'label' => 'Country', 'value' => $account->country, 'col' => 'col-md-2', 'optional' => true, 'attrs' => ['maxlength' => 100]])
      </div>
    </div>

    <div class="ad-form-section">
      <h3>Volume rates</h3>
      <p class="ad-card-sub">Leave a rate empty to use the standard price. Rush, add-ons and shipping keep their standard prices.</p>
      <div class="row g-3">
        @include($field, ['name' => 'page_rate', 'label' => 'Certified, per page', 'type' => 'number', 'prefix' => '$', 'value' => $account->page_rate_cents !== null ? $money::format($account->page_rate_cents) : '', 'col' => 'col-md-4', 'optional' => true, 'hint' => 'Standard: $'.$rates['certified_page_rate'], 'attrs' => ['min' => '0.01', 'step' => '0.01']])
        @include($field, ['name' => 'word_rate', 'label' => 'Standard, per word', 'type' => 'number', 'prefix' => '$', 'value' => $account->word_rate_micros !== null ? $money::formatRate($account->word_rate_micros) : '', 'col' => 'col-md-4', 'optional' => true, 'hint' => 'Standard: $'.$rates['standard_word_rate'], 'attrs' => ['min' => '0.0001', 'step' => '0.0001']])
      </div>
    </div>

    <div class="ad-form-section">
      <h3>Billing and team</h3>
      <div class="row g-3">
        <div class="col-12">
          @include('admin.settings.partials.switch', ['name' => 'net_terms', 'label' => 'Net terms: order now, pay on the monthly invoice', 'checked' => $account->net_terms, 'hint' => 'Team members get a “Monthly invoice” option at checkout. Work starts right away.'])
        </div>
        @include($field, ['name' => 'net_terms_days', 'label' => 'Invoice due after', 'type' => 'number', 'suffix' => 'days', 'value' => $account->net_terms_days ?? 30, 'col' => 'col-md-4', 'attrs' => ['min' => 7, 'max' => 90, 'required' => 'required']])
        @include($field, ['name' => 'seat_limit', 'label' => 'Team seats', 'type' => 'number', 'value' => $account->seat_limit ?? 5, 'col' => 'col-md-4', 'hint' => 'Members plus open invitations.', 'attrs' => ['min' => 1, 'max' => 500, 'required' => 'required']])
        <div class="col-md-4">
          <label class="form-label" for="f_status">Status</label>
          <select class="form-select @error('status') is-invalid @enderror" id="f_status" name="status" required>
            @foreach (\App\Enums\BusinessAccountStatus::cases() as $status)
              <option value="{{ $status->value }}" @selected(old('status', $account->status?->value ?? 'active') === $status->value)>{{ $status->label() }}</option>
            @endforeach
          </select>
          <div class="form-text">Suspended: standard prices, no Net-30, no new invitations.</div>
          @error('status')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
          <label class="form-label" for="f_notes">Notes <span class="opt">optional</span></label>
          <textarea class="form-control @error('notes') is-invalid @enderror" id="f_notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $account->notes) }}</textarea>
          <div class="form-text">For the team only.</div>
          @error('notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
      </div>
    </div>

    <div class="ad-form-actions">
      <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>{{ $editing ? 'Save' : 'Create business account' }}</button>
      <a href="{{ $editing ? route('admin.business-accounts.show', $account) : route('admin.business-accounts.index') }}" class="btn btn-ghost-ad">Cancel</a>
    </div>
  </form>
@endsection
