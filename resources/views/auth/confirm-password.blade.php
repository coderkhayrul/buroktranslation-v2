@extends('layouts.frontend')

@section('title', 'Confirm Your Password | Burok Translation')
@section('meta_robots', 'noindex, nofollow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     CONFIRM PASSWORD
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
              <div class="auth-modal-icon ms-0"><i class="fa-solid fa-shield-halved"></i></div>
              <h1>Confirm it's you</h1>
              <p>This is a secure area of your account. Enter your password to continue.</p>
            </div>

            @include('auth.partials.alert', ['id' => 'confirmAlert'])

            <form method="POST" action="{{ route('password.confirm') }}" id="confirmForm" class="auth-form" novalidate>
              @csrf
              <div class="field @error('password') has-error @enderror">
                <div class="label-row">
                  <label class="form-label" for="confirmPassword">Password</label>
                  <a href="{{ route('password.request') }}" class="small-link">Forgot password?</a>
                </div>
                <div class="input-icon">
                  <i class="fa-solid fa-lock"></i>
                  <input type="password" class="form-control @error('password') is-invalid @enderror" id="confirmPassword" name="password" autocomplete="current-password" placeholder="Your password" required autofocus>
                  <button type="button" class="pw-toggle" aria-label="Show password" data-target="#confirmPassword"><i class="fa-regular fa-eye"></i></button>
                </div>
                <div class="field-error">@error('password'){{ $message }}@else Enter your password.@enderror</div>
              </div>

              <button type="submit" class="btn btn-brand btn-lg w-100" id="confirmBtn" data-busy="Checking">Confirm</button>
            </form>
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
