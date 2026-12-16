@extends('layouts.admin')

@section('title', 'New ticket')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New ticket',
      'sub' => 'Open a conversation with a customer. The first message is emailed to them.',
      'crumbs' => ['Tickets' => route('admin.tickets.index'), 'New ticket' => null],
  ])

  <section class="ad-card">
    <form method="POST" action="{{ route('admin.tickets.store') }}" class="ad-form" novalidate>
      @csrf
      <div class="ad-form-section">
        <h3>Customer</h3>
        <div class="row g-3">
          @include('admin.settings.partials.field', ['name' => 'name', 'label' => 'Name', 'attrs' => ['maxlength' => 120, 'required' => 'required', 'autocomplete' => 'off']])
          @include('admin.settings.partials.field', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'hint' => 'Linked to the customer account with this email, if there is one.', 'attrs' => ['maxlength' => 191, 'required' => 'required', 'autocomplete' => 'off']])
          @include('admin.settings.partials.field', ['name' => 'order_number', 'label' => 'Order', 'optional' => true, 'hint' => 'Like BT-123456.', 'attrs' => ['maxlength' => 9, 'spellcheck' => 'false']])
          <div class="col-md-6">
            <label class="form-label" for="f_priority">Priority</label>
            <select class="form-select @error('priority') is-invalid @enderror" id="f_priority" name="priority">
              @foreach ($priorities as $p)<option value="{{ $p->value }}" @selected(old('priority', 'normal') === $p->value)>{{ $p->label() }}</option>@endforeach
            </select>
            @error('priority')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          </div>
        </div>
      </div>
      <div class="ad-form-section">
        <h3>Message</h3>
        <div class="row g-3">
          @include('admin.settings.partials.field', ['name' => 'subject', 'label' => 'Subject', 'col' => 'col-12', 'attrs' => ['maxlength' => 200, 'required' => 'required']])
          <div class="col-12">
            <label class="form-label" for="f_message">Message</label>
            <textarea class="form-control @error('message') is-invalid @enderror" id="f_message" name="message" rows="8" maxlength="10000" required>{{ old('message') }}</textarea>
            @error('message')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            <div class="form-text">Plain text. Leave a blank line between paragraphs.</div>
          </div>
        </div>
      </div>
      <div class="ad-form-actions">
        <button type="submit" class="btn btn-brand" data-busy="Sending…"><i class="fa-solid fa-paper-plane"></i>Open ticket and send</button>
        <a href="{{ route('admin.tickets.index') }}" class="btn btn-ghost-ad">Cancel</a>
      </div>
    </form>
  </section>
@endsection
