@extends('layouts.panel-auth')

@section('title', 'Sign In')
@section('portal', 'Linguist')
@section('brand_url', route('linguist.login'))

@section('content')
  @include('panel-auth.login-form', [
      'action' => route('linguist.login.store'),
      'forgotUrl' => route('linguist.password.request'),
      'chip' => 'Linguist portal',
      'heading' => 'Sign in to Burok Linguist',
      'lead' => 'Use your linguist account to see assignments, deadlines and payouts.',
  ])
  <p class="pa-switch">Want to translate with us? <a href="{{ url('/translator') }}">Apply as a linguist</a></p>
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
