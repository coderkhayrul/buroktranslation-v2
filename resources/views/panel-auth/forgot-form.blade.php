{{-- Staff forgot-password form. Expects: $action, $loginUrl --}}
<div class="pa-icon"><i class="fa-solid fa-key"></i></div>
<h1 class="pa-title">Reset your password</h1>
<p class="pa-sub">Enter your work email. If it belongs to an active account, we'll send a link to choose a new password.</p>

@include('panel-auth.alert')

<form method="POST" action="{{ $action }}" class="pa-form" id="staffForgotForm" novalidate>
  @csrf
  <div class="field @error('email') has-error @enderror">
    <label class="form-label" for="staffEmail">Work email</label>
    <div class="pa-input">
      <i class="fa-regular fa-envelope"></i>
      <input type="email" class="form-control @error('email') is-invalid @enderror" id="staffEmail" name="email" value="{{ old('email') }}" autocomplete="username" inputmode="email" placeholder="you@buroktranslation.com" required autofocus>
    </div>
    <div class="field-error">@error('email'){{ $message }}@else Enter a valid email address.@enderror</div>
  </div>

  <button type="submit" class="btn btn-brand btn-lg" data-busy="Sending"><i class="fa-regular fa-paper-plane"></i>Send reset link</button>
</form>

<p class="pa-switch">Remembered it? <a href="{{ $loginUrl }}">Back to sign in</a></p>
