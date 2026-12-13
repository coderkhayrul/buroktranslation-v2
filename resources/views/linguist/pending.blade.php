@extends('layouts.panel-auth')

@section('title', 'Application status')
@section('portal', 'Linguist')
@section('brand_url', route('linguist.pending'))

@section('content')
  <div class="pa-icon"><i class="fa-regular fa-hourglass-half"></i></div>
  <span class="pa-chip"><i class="fa-solid fa-clock"></i>{{ $linguist->status->label() }}</span>
  <h1 class="pa-title">Thanks, {{ $linguist->first_name }}. We're reviewing your application.</h1>
  <p class="pa-sub">Our team checks every linguist's languages and samples before the first assignment. We'll email {{ $linguist->email }} as soon as your account is approved.</p>

  <form method="POST" action="{{ route('linguist.logout') }}" class="pa-form">
    @csrf
    <button type="submit" class="btn btn-ghost-ad btn-lg"><i class="fa-solid fa-right-from-bracket"></i>Sign out</button>
  </form>
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
