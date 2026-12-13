@extends('admin.settings.layout')

@section('settings_title', 'Email (SMTP)')
@section('settings_sub', 'How the site sends email: order updates, password resets and account emails.')

@php
    $mailers = ['smtp' => 'SMTP', 'ses' => 'Amazon SES', 'mailgun' => 'Mailgun', 'postmark' => 'Postmark', 'log' => 'Log only (no email sent)'];
    $current = old('mailer', $values['mailer']);
@endphp

@section('settings_content')
<form method="POST" action="{{ route('admin.settings.mail.update') }}" class="ad-form" novalidate>
  @csrf
  @method('PUT')

  <div class="ad-form-section">
    <h3>Mail driver</h3>
    <p>Credentials are encrypted when saved and are never shown again.</p>
    <div class="row g-3">
      <div class="col-md-6">
        <label class="form-label" for="f_mailer">Driver</label>
        <select class="form-select @error('mailer') is-invalid @enderror" id="f_mailer" name="mailer" data-show-source>
          @foreach ($mailers as $key => $label)
            <option value="{{ $key }}" @selected($current === $key)>{{ $label }}{{ $available[$key] ? '' : ' (package needed)' }}</option>
          @endforeach
        </select>
        @error('mailer')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @foreach ($packages as $mailer => $package)
        @unless ($available[$mailer])
        <div class="col-12" data-show-when="mailer={{ $mailer }}">
          <div class="ad-note warn"><i class="fa-solid fa-triangle-exclamation"></i><p>{{ $mailers[$mailer] }} needs an extra package on the server: <code>composer require {{ $package }}</code>. Until then, emails can't be sent with it.</p></div>
        </div>
        @endunless
      @endforeach
    </div>
  </div>

  <div class="ad-form-section" data-show-when="mailer=smtp">
    <h3>SMTP server</h3>
    <p>From your email provider, e.g. Google Workspace, Microsoft 365 or Zoho.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'host', 'label' => 'Host', 'value' => $values['host'], 'attrs' => ['placeholder' => 'smtp.example.com', 'maxlength' => 255, 'spellcheck' => 'false']])
      @include('admin.settings.partials.field', ['name' => 'port', 'label' => 'Port', 'type' => 'number', 'col' => 'col-md-3 col-6', 'value' => $values['port'], 'attrs' => ['min' => 1, 'max' => 65535]])
      <div class="col-md-3 col-6">
        <label class="form-label" for="f_encryption">Encryption</label>
        <select class="form-select @error('encryption') is-invalid @enderror" id="f_encryption" name="encryption">
          @foreach (['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None'] as $key => $label)
            <option value="{{ $key }}" @selected(old('encryption', $values['encryption']) === $key)>{{ $label }}</option>
          @endforeach
        </select>
        @error('encryption')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
      </div>
      @include('admin.settings.partials.field', ['name' => 'username', 'label' => 'Username', 'value' => $values['username'], 'optional' => true, 'attrs' => ['autocomplete' => 'off', 'maxlength' => 255, 'spellcheck' => 'false']])
      @include('admin.settings.partials.secret', ['name' => 'password', 'label' => 'Password', 'saved' => $saved_secrets['password']])
    </div>
  </div>

  <div class="ad-form-section" data-show-when="mailer=ses">
    <h3>Amazon SES</h3>
    <p>An IAM user with permission to send through SES.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'ses_key', 'label' => 'Access key ID', 'value' => $values['ses_key'], 'attrs' => ['autocomplete' => 'off', 'spellcheck' => 'false']])
      @include('admin.settings.partials.secret', ['name' => 'ses_secret', 'label' => 'Secret access key', 'saved' => $saved_secrets['ses_secret']])
      @include('admin.settings.partials.field', ['name' => 'ses_region', 'label' => 'Region', 'value' => $values['ses_region'], 'attrs' => ['placeholder' => 'us-east-1']])
    </div>
  </div>

  <div class="ad-form-section" data-show-when="mailer=mailgun">
    <h3>Mailgun</h3>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'mailgun_domain', 'label' => 'Sending domain', 'value' => $values['mailgun_domain'], 'attrs' => ['placeholder' => 'mg.example.com', 'spellcheck' => 'false']])
      @include('admin.settings.partials.secret', ['name' => 'mailgun_secret', 'label' => 'API key', 'saved' => $saved_secrets['mailgun_secret']])
      <div class="col-md-6">
        <label class="form-label" for="f_mailgun_endpoint">Region</label>
        <select class="form-select" id="f_mailgun_endpoint" name="mailgun_endpoint">
          <option value="api.mailgun.net" @selected(old('mailgun_endpoint', $values['mailgun_endpoint']) === 'api.mailgun.net')>US</option>
          <option value="api.eu.mailgun.net" @selected(old('mailgun_endpoint', $values['mailgun_endpoint']) === 'api.eu.mailgun.net')>EU</option>
        </select>
      </div>
    </div>
  </div>

  <div class="ad-form-section" data-show-when="mailer=postmark">
    <h3>Postmark</h3>
    <div class="row g-3">
      @include('admin.settings.partials.secret', ['name' => 'postmark_token', 'label' => 'Server API token', 'saved' => $saved_secrets['postmark_token']])
    </div>
  </div>

  <div class="ad-form-section">
    <h3>Sender</h3>
    <p>Who emails appear to come from. Use an address on a domain your provider has verified.</p>
    <div class="row g-3">
      @include('admin.settings.partials.field', ['name' => 'from_address', 'label' => 'From address', 'type' => 'email', 'value' => $values['from_address'], 'attrs' => ['required' => 'required', 'maxlength' => 255]])
      @include('admin.settings.partials.field', ['name' => 'from_name', 'label' => 'From name', 'value' => $values['from_name'], 'attrs' => ['required' => 'required', 'maxlength' => 100]])
    </div>
  </div>

  <div class="ad-form-actions">
    <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save email settings</button>
  </div>
</form>

<form method="POST" action="{{ route('admin.settings.mail.test') }}" class="ad-form ad-form-actions" novalidate>
  @csrf
  <div class="w-100">
    <h3 class="fs-6 mb-1">Send a test email</h3>
    <p class="form-text mt-0 mb-2">Uses the saved settings above. Save first if you changed anything.</p>
    <div class="test-box">
      <input type="email" class="form-control @error('test_email') is-invalid @enderror" name="test_email" value="{{ old('test_email', auth('admin')->user()->email) }}" aria-label="Send the test to" required maxlength="255">
      <button type="submit" class="btn btn-ghost-ad" data-busy="Sending…"><i class="fa-regular fa-paper-plane"></i>Send test email</button>
    </div>
    @error('test_email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
  </div>
</form>
@endsection
