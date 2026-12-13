@extends('layouts.panel-auth')

@section('title', 'Dashboard')
@section('portal', 'Linguist')
@section('brand_url', route('linguist.dashboard'))

@section('content')
  <span class="pa-chip"><i class="fa-solid fa-circle-check"></i>{{ $linguist->status->label() }}</span>
  <h1 class="pa-title">Welcome, {{ $linguist->first_name }}</h1>
  <p class="pa-sub">Your account is active. Assignments, deadlines and payouts will appear here.</p>

  @include('panel-auth.alert')

  <form method="POST" action="{{ route('linguist.logout') }}" class="pa-form">
    @csrf
    <button type="submit" class="btn btn-ghost-ad btn-lg"><i class="fa-solid fa-right-from-bracket"></i>Sign out</button>
  </form>
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
