@extends('layouts.frontend')

@section('title', 'Log In | Burok Translation')
@section('meta_description', 'Log in to your Burok Translation account to track orders and download your translations.')
@section('meta_robots', 'noindex, follow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     LOG IN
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
              <h1>Welcome back</h1>
              <p>Log in to track orders, download translations and reorder in a few taps.</p>
            </div>

            <div class="social-login">
              <a href="#" class="btn-social" data-provider="google"><i class="fa-brands fa-google"></i><span>Continue with Google</span></a>
              <div class="social-row">
                <a href="#" class="btn-social" data-provider="apple"><i class="fa-brands fa-apple"></i><span>Apple</span></a>
                <a href="#" class="btn-social" data-provider="microsoft"><i class="fa-brands fa-microsoft"></i><span>Microsoft</span></a>
              </div>
            </div>

            <div class="auth-divider"><span>or log in with email</span></div>

            @include('auth.partials.alert', ['id' => 'loginAlert'])

            <form method="POST" action="{{ route('login') }}" id="loginForm" class="auth-form" novalidate>
              @csrf
              <div class="field @error('email') has-error @enderror">
                <label class="form-label" for="loginEmail">Email</label>
                <div class="input-icon">
                  <i class="fa-regular fa-envelope"></i>
                  <input type="email" class="form-control @error('email') is-invalid @enderror" id="loginEmail" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" placeholder="name@example.com" required autofocus>
                </div>
                <div class="field-error">@error('email'){{ $message }}@else Enter a valid email, like name@example.com.@enderror</div>
              </div>

              <div class="field @error('password') has-error @enderror">
                <div class="label-row">
                  <label class="form-label" for="loginPassword">Password</label>
                  <a href="{{ route('password.request') }}" class="small-link">Forgot password?</a>
                </div>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <input type="password" class="form-control @error('password') is-invalid @enderror" id="loginPassword" name="password" autocomplete="current-password" placeholder="Your password" required>
                  <button type="button" class="pw-toggle" aria-label="Show password" data-target="#loginPassword"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div class="field-error">@error('password'){{ $message }}@else Enter your password.@enderror</div>
              </div>

              <div class="form-check remember">
                <input class="form-check-input" type="checkbox" id="remember" name="remember" value="1" @checked(old('remember', true))>
                <label class="form-check-label" for="remember">Keep me logged in on this device</label>
              </div>

              <button type="submit" class="btn btn-brand btn-lg w-100" id="loginBtn" data-busy="Logging in">Log in</button>
            </form>

            <p class="auth-switch">New to Burok? <a href="{{ route('register') }}">Create an account</a></p>
            <p class="auth-guest"><a href="{{ url('/order') }}"><i class="fa-solid fa-bolt"></i>Order without an account</a></p>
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
