@extends('layouts.frontend')

@section('title', 'Choose a New Password | Burok Translation')
@section('meta_robots', 'noindex, nofollow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     RESET PASSWORD
========================================================== -->
<section class="auth-section">
  <div class="auth-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="auth-shell">
      <div class="row g-0">

        <!-- Form -->
        <div class="col-lg-6">
          <div class="auth-form-wrap">
            <div class="auth-head">
              <div class="auth-modal-icon ms-0"><i class="fa-solid fa-lock"></i></div>
              <h1>Choose a new password</h1>
              <p>Pick a password you haven't used for Burok before. You'll be logged in once it's saved.</p>
            </div>

            @include('auth.partials.alert', ['id' => 'resetAlert'])

            <form method="POST" action="{{ url('/reset-password') }}" id="newPasswordForm" class="auth-form" novalidate>
              @csrf
              <input type="hidden" name="token" value="{{ request()->route('token') }}">

              <div class="field @error('email') has-error @enderror">
                <label class="form-label" for="resetEmail">Email</label>
                <div class="input-icon">
                  <i class="fa-regular fa-envelope"></i>
                  <input type="email" class="form-control @error('email') is-invalid @enderror" id="resetEmail" name="email" value="{{ old('email', request()->query('email')) }}" autocomplete="email" inputmode="email" placeholder="name@example.com" required>
                </div>
                <div class="field-error">@error('email'){{ $message }}@else Enter a valid email, like name@example.com.@enderror</div>
              </div>

              <div class="field @error('password') has-error @enderror">
                <label class="form-label" for="newPassword">New password</label>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <input type="password" class="form-control @error('password') is-invalid @enderror" id="newPassword" name="password" autocomplete="new-password" required aria-describedby="pwRules" data-pw-rules autofocus>
                  <button type="button" class="pw-toggle" aria-label="Show password" data-target="#newPassword"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div class="pw-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                <ul class="pw-rules list-unstyled" id="pwRules">
                  <li data-rule="length"><i class="fa-solid fa-check"></i>At least 8 characters</li>
                  <li data-rule="case"><i class="fa-solid fa-check"></i>Upper and lowercase letters</li>
                  <li data-rule="number"><i class="fa-solid fa-check"></i>At least one number</li>
                </ul>
                <div class="field-error">@error('password'){{ $message }}@else Choose a password that meets all three rules.@enderror</div>
              </div>

              <div class="field">
                <label class="form-label" for="newConfirm">Confirm new password</label>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <input type="password" class="form-control" id="newConfirm" name="password_confirmation" autocomplete="new-password" required data-match="#newPassword">
                  <button type="button" class="pw-toggle" aria-label="Show password" data-target="#newConfirm"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div class="field-error">The passwords don't match.</div>
              </div>

              <button type="submit" class="btn btn-brand btn-lg w-100" id="newPasswordBtn" data-busy="Saving">Save new password</button>
            </form>

            <p class="auth-switch">Link expired? <a href="{{ url('/forgot-password') }}">Get a new one</a></p>
          </div>
        </div>

        <!-- Side panel -->
        <div class="col-lg-6">
          @include('auth.partials.side-account')
        </div>

      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/auth.js') }}"></script>
@endpush
