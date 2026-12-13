@extends('layouts.frontend')

@section('title', 'Confirm Your Email | Burok Translation')
@section('meta_robots', 'noindex, nofollow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     VERIFY EMAIL
========================================================== -->
<section class="auth-section">
  <div class="auth-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="auth-shell">
      <div class="row g-0">

        <!-- Panel -->
        <div class="col-lg-6">
          <div class="auth-form-wrap">
            <div class="verify-panel" id="verifyPanel">
              <div class="auth-modal-icon"><i class="fa-solid fa-envelope-circle-check"></i></div>
              <h1>Check your inbox</h1>
              <p>We sent a confirmation link to <strong id="verifyEmail">{{ auth()->user()?->email ?? 'your email address' }}</strong>. Open it to activate your account.</p>

              @if (session('status') === 'verification-link-sent')
              <div class="auth-alert show success text-start" role="alert"><i class="fa-solid fa-circle-check"></i>A new confirmation link is on its way.</div>
              @endif

              <div class="verify-actions">
                <a href="{{ url('/order') }}" class="btn btn-brand btn-lg w-100">Start an order</a>
                <form method="POST" action="{{ url('/email/verification-notification') }}" id="resendForm">
                  @csrf
                  <button type="submit" class="btn btn-outline-ink w-100" id="resendBtn">Resend email</button>
                </form>
              </div>

              <form method="POST" action="{{ url('/logout') }}" class="auth-switch">
                @csrf
                Wrong email? <button type="submit" class="btn btn-link p-0 align-baseline fw-bold">Log out and sign up again</button>
              </form>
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
