@extends('layouts.panel-auth')

@section('title', 'Sign In')
@section('portal', 'Admin')
@section('brand_url', url('/admin/login'))

@section('content')
  @include('panel-auth.login-form', [
      'action' => url('/admin/login'),
      'forgotUrl' => url('/admin/forgot-password'),
      'chip' => 'Admin portal',
      'heading' => 'Sign in to Burok Admin',
      'lead' => 'Use your staff account to manage orders, linguists and settings.',
  ])
  
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
