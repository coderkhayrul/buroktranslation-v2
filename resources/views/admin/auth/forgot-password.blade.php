@extends('layouts.panel-auth')

@section('title', 'Reset Password')
@section('portal', 'Admin')
@section('brand_url', route('admin.login'))

@section('content')
  @include('panel-auth.forgot-form', [
      'action' => route('admin.password.email'),
      'loginUrl' => route('admin.login'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
