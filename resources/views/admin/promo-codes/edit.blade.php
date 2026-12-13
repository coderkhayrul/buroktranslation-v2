@extends('layouts.admin')

@section('title', 'Edit '.$promoCode->code)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $promoCode->code,
      'sub' => 'Used '.number_format($promoCode->redemptions_count).' times',
      'crumbs' => ['Promo codes' => route('admin.promo-codes.index'), $promoCode->code => null],
  ])

  <section class="ad-card">
    @include('admin.promo-codes.partials.form')

    @can('delete', $promoCode)
    <form method="POST" action="{{ route('admin.promo-codes.destroy', $promoCode) }}" class="mt-3" data-confirm="Delete the promo code {{ $promoCode->code }}? This cannot be undone.">
      @csrf
      @method('DELETE')
      <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Delete promo code</button>
    </form>
    @endcan
  </section>
@endsection
