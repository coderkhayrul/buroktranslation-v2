@extends('layouts.panel-auth')

@section('title', 'Choose a New Password')
@section('portal', 'Linguist')
@section('brand_url', url('/linguist/login'))

@section('content')
  @include('panel-auth.reset-form', [
      'action' => url('/linguist/reset-password'),
      'forgotUrl' => url('/linguist/forgot-password'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-linguist')
@endsection
