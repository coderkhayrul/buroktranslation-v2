@extends('layouts.panel-auth')

@section('title', 'Choose a New Password')
@section('portal', 'Linguist')
@section('brand_url', route('linguist.login'))

@section('content')
  @include('panel-auth.reset-form', [
      'action' => route('linguist.password.store'),
      'forgotUrl' => route('linguist.password.request'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
