@extends('layouts.frontend')

@section('title', 'Reset Your Password | Burok Translation')
@section('meta_description', 'Forgot your Burok Translation password? Enter your email and we will send you a link to choose a new one.')
@section('meta_robots', 'noindex, follow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     FORGOT PASSWORD
========================================================== -->
<section class="auth-section">
  <div class="auth-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="auth-shell">
      <div class="row g-0">

        <!-- Form -->
        <div class="col-lg-6">
          <div class="auth-form-wrap">

            @if (session('status'))
            <div class="verify-panel" id="forgotDone">
              <div class="auth-modal-icon"><i class="fa-solid fa-envelope-circle-check"></i></div>
              <h1>Check your email</h1>
              <p>If an account exists for <strong>{{ old('email', 'that email') }}</strong>, a reset link is on its way. It expires in {{ config('auth.passwords.users.expire', 60) }} minutes.</p>
              <div class="verify-actions">
                <a href="{{ route('login') }}" class="btn btn-outline-ink w-100">Back to log in</a>
              </div>
              <p class="auth-switch">Didn't get it? <a href="{{ route('password.request') }}">Send another link</a></p>
            </div>
            @else
            <div id="forgotForm">
              <div class="auth-head">
                <div class="auth-modal-icon ms-0"><i class="fa-solid fa-key"></i></div>
                <h1>Reset your password</h1>
                <p>Enter the email you use for Burok. We'll send a link to choose a new password.</p>
              </div>

              @include('auth.partials.alert', ['id' => 'forgotAlert'])

              <form method="POST" action="{{ route('password.email') }}" id="resetForm" class="auth-form" novalidate>
                @csrf
                <div class="field @error('email') has-error @enderror">
                  <label class="form-label" for="resetEmail">Email</label>
                  <div class="input-icon">
                    <i class="fa-regular fa-envelope"></i>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="resetEmail" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" placeholder="name@example.com" required autofocus>
                  </div>
                  <div class="field-error">@error('email'){{ $message }}@else Enter a valid email, like name@example.com.@enderror</div>
                </div>
                <button type="submit" class="btn btn-brand btn-lg w-100" id="resetBtn" data-busy="Sending">Send reset link</button>
              </form>

              <p class="auth-switch">Remembered it? <a href="{{ route('login') }}">Back to log in</a></p>
            </div>
            @endif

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
