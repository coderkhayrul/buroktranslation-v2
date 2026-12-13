@extends('admin.settings.layout')

@section('settings_title', 'SMS')
@section('settings_sub', 'Text message updates for customers and linguists.')

@php $driver = old('driver', $values['driver']); @endphp

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.sms.update') }}" class="ad-form" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <div class="row g-3">
      <div class="col-12">
        @include('admin.settings.partials.switch', ['name' => 'enabled', 'label' => 'Send SMS', 'checked' => $values['enabled'], 'hint' => 'When off, no text messages are sent, whatever the event settings below.'])
      </div>
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Provider</h3>
    <p>Keys are encrypted when saved and are never shown again.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="f_driver">SMS gateway</label>
        <select class="form-select @error('driver') is-invalid @enderror" id="f_driver" name="driver" data-show-source>
          @foreach ($drivers as $key => $label)
            <option value="{{ $key }}" @selected($driver === $key)>{{ $label }}</option>
          @endforeach
        </select>
        @error('driver')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'sender_id', 'label' => 'Sender', 'value' => $values['sender_id'], 'optional' => true, 'hint' => 'A phone number like +18005550199, a name up to 11 characters, or (Twilio) a Messaging Service SID.', 'attrs' => ['maxlength' => 34, 'spellcheck' => 'false']])
    </div>

    <div class="row g-3 mt-0">
      @include('admin.settings.partials.secret', ['name' => 'api_key', 'label' => 'API key', 'saved' => $saved_secrets['api_key'], 'hint' => 'Twilio: your Account SID (starts with AC), from Account info in the Twilio Console.'])
      @include('admin.settings.partials.secret', ['name' => 'api_secret', 'label' => 'API secret', 'saved' => $saved_secrets['api_secret'], 'hint' => 'Twilio: your Auth Token. Custom API: only for basic auth or the fields option.'])
    </div>
  </div>

  <div class="ad-form-section" data-show-when="driver=custom_http">
    <h3>Custom HTTP API</h3>
    <p>For any provider with an HTTPS API that takes the number, text and sender as named fields.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'custom_url', 'label' => 'API URL', 'col' => 'col-12', 'type' => 'url', 'value' => $values['custom_url'], 'attrs' => ['placeholder' => 'https://api.provider.com/v1/sms', 'maxlength' => 255, 'spellcheck' => 'false']])
      <div class="col-md-6">
        <label class="form-label" for="f_custom_method">Method</label>
        <select class="form-select" id="f_custom_method" name="custom_method">
          @foreach (['POST' => 'POST (JSON body)', 'GET' => 'GET (query string)'] as $key => $label)
            <option value="{{ $key }}" @selected(old('custom_method', $values['custom_method']) === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label" for="f_custom_auth">Authentication</label>
        <select class="form-select @error('custom_auth') is-invalid @enderror" id="f_custom_auth" name="custom_auth">
          @foreach (['bearer' => 'Bearer token (API key)', 'basic' => 'Basic auth (key + secret)', 'params' => 'api_key / api_secret fields', 'none' => 'None'] as $key => $label)
            <option value="{{ $key }}" @selected(old('custom_auth', $values['custom_auth']) === $key)>{{ $label }}</option>
          @endforeach
        </select>
      </div>
      @include('admin.settings.partials.field', ['name' => 'custom_to_param', 'label' => 'Recipient field', 'col' => 'col-md-4', 'value' => $values['custom_to_param'], 'attrs' => ['maxlength' => 40]])
      @include('admin.settings.partials.field', ['name' => 'custom_message_param', 'label' => 'Message field', 'col' => 'col-md-4', 'value' => $values['custom_message_param'], 'attrs' => ['maxlength' => 40]])
      @include('admin.settings.partials.field', ['name' => 'custom_sender_param', 'label' => 'Sender field', 'col' => 'col-md-4', 'value' => $values['custom_sender_param'], 'attrs' => ['maxlength' => 40]])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Send a text when</h3>
    <p>Each event also needs SMS switched on above.</p>
    <div class="row g-2">
      @foreach ($events as $event)
        <div class="col-md-4">
          @include('admin.settings.partials.switch', ['name' => 'event_'.$event->value, 'label' => $event->label(), 'checked' => $values['event_'.$event->value], 'hint' => $event->description(), 'class' => 'compact h-100'])
        </div>
      @endforeach
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save SMS settings</button>
  </div>
</form>

<form method="POST" action="{{ route('admin.settings.sms.test') }}" class="ad-form ad-form-actions" novalidate>
  @csrf
  <div class="w-100">
    <h3 class="fs-6 mb-1">Send a test SMS</h3>
    <p class="form-text mt-0 mb-2">Uses the saved settings above, and SMS must be switched on. Providers may charge for it.</p>
    <div class="test-box">
      <input type="tel" class="form-control @error('test_phone') is-invalid @enderror" name="test_phone" value="{{ old('test_phone') }}" placeholder="+18005550199" aria-label="Phone number for the test" required maxlength="20">
      <button type="submit" class="btn btn-ghost-ad" data-busy="Sending…"><i class="fa-regular fa-paper-plane"></i>Send test SMS</button>
    </div>
    @error('test_phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  </div>
</form>
@endsection
