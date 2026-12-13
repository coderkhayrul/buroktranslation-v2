@extends('layouts.admin')

@section('title', 'New promo code')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New promo code',
      'crumbs' => ['Promo codes' => route('admin.promo-codes.index'), 'New promo code' => null],
  ])

  <section class="ad-card">
    @include('admin.promo-codes.partials.form')
  </section>
@endsection
