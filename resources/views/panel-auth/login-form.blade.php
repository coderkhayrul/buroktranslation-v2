{{-- Staff login form. Expects: $action, $forgotUrl, $chip, $heading, $lead --}}
<span class="pa-chip"><i class="fa-solid fa-shield-halved"></i>{{ $chip }}</span>
<h1 class="pa-title">{{ $heading }}</h1>
<p class="pa-sub">{{ $lead }}</p>

@include('panel-auth.alert')

<form method="POST" action="{{ $action }}" class="pa-form" id="staffLoginForm" novalidate>
  @csrf
  <div class="field @error('email') has-error @enderror">
    <label class="form-label" for="staffEmail">Work email</label>
    <div class="pa-input">
      <i class="fa-regular fa-envelope"></i>
      <input type="email" class="form-control @error('email') is-invalid @enderror" id="staffEmail" name="email" value="{{ old('email') }}" autocomplete="username" inputmode="email" placeholder="you@buroktranslation.com" required autofocus>
    </div>
    <div class="field-error">@error('email'){{ $message }}@else Enter a valid email address.@enderror</div>
  </div>

  <div class="field @error('password') has-error @enderror">
    <div class="pa-label-row">
      <label class="form-label" for="staffPassword">Password</label>
      <a href="{{ $forgotUrl }}" class="pa-small-link">Forgot password?</a>
    </div>
    <div class="pa-input">
      <i class="fa-solid fa-lock"></i>
      <input type="password" class="form-control @error('password') is-invalid @enderror" id="staffPassword" name="password" autocomplete="current-password" placeholder="Your password" required>
      <button type="button" class="pa-pw-toggle" aria-label="Show password" data-target="#staffPassword"><i class="fa-regular fa-eye"></i></button>
    </div>
    <div class="field-error">@error('password'){{ $message }}@else Enter your password.@enderror</div>
  </div>

  <div class="form-check pa-remember">
    <input class="form-check-input" type="checkbox" id="staffRemember" name="remember" value="1" @checked(old('remember'))>
    <label class="form-check-label" for="staffRemember">Keep me signed in on this device</label>
  </div>

  <button type="submit" class="btn btn-brand btn-lg" data-busy="Signing in"><i class="fa-solid fa-right-to-bracket"></i>Sign in</button>
</form>
