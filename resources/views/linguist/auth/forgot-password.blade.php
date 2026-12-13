@extends('layouts.panel-auth')

@section('title', 'Reset Password')
@section('portal', 'Linguist')
@section('brand_url', route('linguist.login'))

@section('content')
  @include('panel-auth.forgot-form', [
      'action' => route('linguist.password.email'),
      'loginUrl' => route('linguist.login'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
