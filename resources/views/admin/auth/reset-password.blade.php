@extends('layouts.panel-auth')

@section('title', 'Choose a New Password')
@section('portal', 'Admin')
@section('brand_url', route('admin.login'))

@section('content')
  @include('panel-auth.reset-form', [
      'action' => route('admin.password.store'),
      'forgotUrl' => route('admin.password.request'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
