{{-- Staff reset-password form. Expects: $action, $forgotUrl --}}
<div class="pa-icon"><i class="fa-solid fa-lock"></i></div>
<h1 class="pa-title">Choose a new password</h1>
<p class="pa-sub">Use at least 12 characters. Avoid passwords you use anywhere else.</p>

@include('panel-auth.alert')

<form method="POST" action="{{ $action }}" class="pa-form" id="staffResetForm" novalidate>
  @csrf
  <input type="hidden" name="token" value="{{ request()->route('token') }}">

  <div class="field @error('email') has-error @enderror">
    <label class="form-label" for="staffEmail">Work email</label>
    <div class="pa-input">
      <i class="fa-regular fa-envelope"></i>
      <input type="email" class="form-control @error('email') is-invalid @enderror" id="staffEmail" name="email" value="{{ old('email', request()->query('email')) }}" autocomplete="username" inputmode="email" required>
    </div>
    <div class="field-error">@error('email'){{ $message }}@else Enter a valid email address.@enderror</div>
  </div>

  <div class="field @error('password') has-error @enderror">
    <label class="form-label" for="staffNewPassword">New password</label>
    <div class="pa-input">
      <i class="fa-solid fa-lock"></i>
      <input type="password" class="form-control @error('password') is-invalid @enderror" id="staffNewPassword" name="password" autocomplete="new-password" data-minlength="12" required autofocus>
      <button type="button" class="pa-pw-toggle" aria-label="Show password" data-target="#staffNewPassword"><i class="fa-regular fa-eye"></i></button>
    </div>
    <div class="field-error">@error('password'){{ $message }}@else Use at least 12 characters.@enderror</div>
  </div>

  <div class="field">
    <label class="form-label" for="staffConfirm">Confirm new password</label>
    <div class="pa-input">
      <i class="fa-solid fa-lock"></i>
      <input type="password" class="form-control" id="staffConfirm" name="password_confirmation" autocomplete="new-password" data-match="#staffNewPassword" required>
      <button type="button" class="pa-pw-toggle" aria-label="Show password" data-target="#staffConfirm"><i class="fa-regular fa-eye"></i></button>
    </div>
    <div class="field-error">The passwords don't match.</div>
  </div>

  <button type="submit" class="btn btn-brand btn-lg" data-busy="Saving"><i class="fa-solid fa-check"></i>Save new password</button>
</form>

<p class="pa-switch">Link expired? <a href="{{ $forgotUrl }}">Request a new one</a></p>
