@extends('layouts.panel-auth')

@section('title', 'Reset Password')
@section('portal', 'Linguist')
@section('brand_url', url('/linguist/login'))

@section('content')
  @include('panel-auth.forgot-form', [
      'action' => url('/linguist/forgot-password'),
      'loginUrl' => url('/linguist/login'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
