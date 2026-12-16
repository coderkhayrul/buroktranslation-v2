@extends('layouts.frontend')

@section('meta_robots', 'noindex, nofollow')
@section('body_class', 'page-account')

@push('styles')
<link rel="stylesheet" href="{{ asset('frontend/css/account.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('frontend/js/account.js') }}"></script>
@endpush

@section('content')
<!-- =========================================================
     CUSTOMER PORTAL
========================================================== -->
<section class="acc-section">
  <div class="container">
    <div class="acc-shell">
      @include('account.partials.sidebar')

      <main class="acc-main" id="accountMain">
        @include('account.partials.flash')
        @yield('account')
      </main>
    </div>
  </div>
</section>
@endsection
