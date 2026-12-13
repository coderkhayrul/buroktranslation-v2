@extends('layouts.panel-auth')

@section('title', 'Sign In')
@section('portal', 'Admin')
@section('brand_url', route('admin.login'))

@section('content')
  @include('panel-auth.login-form', [
      'action' => route('admin.login.store'),
      'forgotUrl' => route('admin.password.request'),
      'chip' => 'Admin portal',
      'heading' => 'Sign in to Burok Admin',
      'lead' => 'Use your staff account to manage orders, linguists and settings.',
  ])
  
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
