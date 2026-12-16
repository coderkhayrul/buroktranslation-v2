@extends('layouts.frontend')

@section('title', 'Create an Account | Burok Translation')
@section('meta_description', 'Create a free Burok Translation account to track orders, keep every translation and check out faster.')
@section('meta_robots', 'noindex, follow')
@section('body_class', 'page-auth')

@section('content')
@php $isBusiness = old('account_type') === 'business'; @endphp
<!-- =========================================================
     CREATE ACCOUNT
========================================================== -->
<section class="auth-section">
  <div class="auth-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="auth-shell">
      <div class="row g-0">

        <!-- Form -->
        <div class="col-lg-6">
          <div class="auth-form-wrap">

            <div id="registerPanel">
              <div class="auth-head">
                <h1>Create your account</h1>
                <p>Free to join. Track orders, keep every translation and check out faster.</p>
              </div>

              <div class="social-login">
                <a href="#" class="btn-social" data-provider="google"><i class="fa-brands fa-google"></i><span>Sign up with Google</span></a>
                <div class="social-row">
                  <a href="#" class="btn-social" data-provider="apple"><i class="fa-brands fa-apple"></i><span>Apple</span></a>
                  <a href="#" class="btn-social" data-provider="microsoft"><i class="fa-brands fa-microsoft"></i><span>Microsoft</span></a>
                </div>
              </div>

              <div class="auth-divider"><span>or sign up with email</span></div>

              @include('auth.partials.alert', ['id' => 'registerAlert'])

              <form method="POST" action="{{ route('register') }}" id="registerForm" class="auth-form" novalidate>
                @csrf
                @feature('business_accounts') {{-- switched off: config/features.php --}}
                <div class="account-type" role="radiogroup" aria-label="Account type">
                  <input type="radio" class="btn-check" name="account_type" id="typePersonal" value="personal" @checked(! $isBusiness)>
                  <label for="typePersonal"><i class="fa-regular fa-user"></i>Personal</label>
                  <input type="radio" class="btn-check" name="account_type" id="typeBusiness" value="business" @checked($isBusiness)>
                  <label for="typeBusiness"><i class="fa-solid fa-briefcase"></i>Business</label>
                </div>
                @endfeature

                <div class="row g-3">
                  <div class="col-sm-6 field @error('first_name') has-error @enderror">
                    <label class="form-label" for="firstName">First name</label>
                    <input type="text" class="form-control @error('first_name') is-invalid @enderror" id="firstName" name="first_name" value="{{ old('first_name') }}" autocomplete="given-name" maxlength="100" required>
                    <div class="field-error">@error('first_name'){{ $message }}@else Enter your first name.@enderror</div>
                  </div>
                  <div class="col-sm-6 field @error('last_name') has-error @enderror">
                    <label class="form-label" for="lastName">Last name</label>
                    <input type="text" class="form-control @error('last_name') is-invalid @enderror" id="lastName" name="last_name" value="{{ old('last_name') }}" autocomplete="family-name" maxlength="100" required>
                    <div class="field-error">@error('last_name'){{ $message }}@else Enter your last name.@enderror</div>
                  </div>
                  @feature('business_accounts') {{-- switched off: config/features.php --}}
                  <div class="col-12 field @error('company') has-error @enderror" id="companyField" @if (! $isBusiness) hidden @endif>
                    <label class="form-label" for="company">Company name</label>
                    <div class="input-icon">
                      <i class="fa-solid fa-building"></i>
                      <input type="text" class="form-control @error('company') is-invalid @enderror" id="company" name="company" value="{{ old('company') }}" autocomplete="organization" maxlength="150" @required($isBusiness)>
                    </div>
                    <div class="field-error">@error('company'){{ $message }}@else Enter your company name.@enderror</div>
                  </div>
                  @endfeature
                  <div class="col-12 field @error('email') has-error @enderror">
                    <label class="form-label" for="regEmail">Email</label>
                    <div class="input-icon">
                      <i class="fa-regular fa-envelope"></i>
                      <input type="email" class="form-control @error('email') is-invalid @enderror" id="regEmail" name="email" value="{{ old('email') }}" autocomplete="email" inputmode="email" placeholder="name@example.com" required>
                    </div>
                    <div class="field-error">@error('email'){{ $message }}@else Enter a valid email, like name@example.com.@enderror</div>
                  </div>
                  <div class="col-12 field @error('phone') has-error @enderror">
                    <label class="form-label" for="regPhone">Phone <span class="optional">optional</span></label>
                    <div class="input-icon">
                      <i class="fa-solid fa-phone"></i>
                      <input type="tel" class="form-control @error('phone') is-invalid @enderror" id="regPhone" name="phone" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" maxlength="30">
                    </div>
                    <div class="field-error">@error('phone'){{ $message }}@enderror</div>
                  </div>
                  <div class="col-12 field @error('password') has-error @enderror">
                    <label class="form-label" for="regPassword">Password</label>
                    <div class="input-icon">
                      <i class="fa-solid fa-lock"></i>
                      <input type="password" class="form-control @error('password') is-invalid @enderror" id="regPassword" name="password" autocomplete="new-password" required aria-describedby="pwRules" data-pw-rules>
                      <button type="button" class="pw-toggle" aria-label="Show password" data-target="#regPassword"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    <div class="pw-meter" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
                    <ul class="pw-rules list-unstyled" id="pwRules">
                      <li data-rule="length"><i class="fa-solid fa-check"></i>At least 8 characters</li>
                      <li data-rule="case"><i class="fa-solid fa-check"></i>Upper and lowercase letters</li>
                      <li data-rule="number"><i class="fa-solid fa-check"></i>At least one number</li>
                    </ul>
                    <div class="field-error">@error('password'){{ $message }}@else Choose a password that meets all three rules.@enderror</div>
                  </div>
                  <div class="col-12 field">
                    <label class="form-label" for="regConfirm">Confirm password</label>
                    <div class="input-icon">
                      <i class="fa-solid fa-lock"></i>
                      <input type="password" class="form-control" id="regConfirm" name="password_confirmation" autocomplete="new-password" required data-match="#regPassword">
                      <button type="button" class="pw-toggle" aria-label="Show password" data-target="#regConfirm"><i class="fa-regular fa-eye"></i></button>
                    </div>
                    <div class="field-error">The passwords don't match.</div>
                  </div>
                </div>

                <div class="form-check remember @error('terms') has-error @enderror">
                  <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" id="regTerms" name="terms" value="1" @checked(old('terms')) required>
                  <label class="form-check-label" for="regTerms">I agree to the <a href="{{ url('/terms') }}">terms of service</a> and <a href="{{ url('/privacy-policy') }}">privacy policy</a>.</label>
                  <div class="field-error">@error('terms'){{ $message }}@else Please accept the terms to create your account.@enderror</div>
                </div>
                <div class="form-check remember mt-2">
                  <input class="form-check-input" type="checkbox" id="regNews" name="newsletter" value="1" @checked(old('newsletter'))>
                  <label class="form-check-label" for="regNews">Send me translation tips and offers, about once a month.</label>
                </div>

                <button type="submit" class="btn btn-brand btn-lg w-100" id="registerBtn" data-busy="Creating account">Create account</button>
              </form>

              <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
            </div>

          </div>
        </div>

        <!-- Side panel -->
        <div class="col-lg-6">
          @include('auth.partials.side-join')
        </div>

      </div>
    </div>
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('frontend/js/auth.js') }}"></script>
@endpush
