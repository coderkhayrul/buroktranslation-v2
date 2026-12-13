@extends('layouts.frontend')

@section('title', 'My Account | Burok Translation')
@section('meta_robots', 'noindex, nofollow')
@section('body_class', 'page-auth')

@section('content')
<!-- =========================================================
     MY ACCOUNT (placeholder until the orders phase)
========================================================== -->
<section class="auth-section">
  <div class="auth-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="auth-shell">
      <div class="row g-0">

        <div class="col-lg-6">
          <div class="auth-form-wrap">
            @if (request()->boolean('verified'))
            <div class="auth-alert show success" role="status"><i class="fa-solid fa-circle-check"></i>Your email is confirmed. Welcome to Burok.</div>
            @endif

            <div class="auth-head">
              <h1>Hi {{ $customer->first_name }}</h1>
              <p>
                {{ $customer->account_type->label() }} account
                @if ($customer->isBusiness() && $customer->company_name) for {{ $customer->company_name }} @endif
                · {{ $customer->email }}
              </p>
            </div>

            <div class="verify-actions">
              <a href="{{ url('/order') }}" class="btn btn-brand btn-lg w-100">Start an order</a>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-ink w-100">Log out</button>
              </form>
            </div>
          </div>
        </div>

        <div class="col-lg-6">
          @include('auth.partials.side-account')
        </div>

      </div>
    </div>
  </div>
</section>
@endsection
