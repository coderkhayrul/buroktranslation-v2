@extends('layouts.panel-auth')

@section('title', 'Choose a New Password')
@section('portal', 'Admin')
@section('brand_url', url('/admin/login'))

@section('content')
  @include('panel-auth.reset-form', [
      'action' => url('/admin/reset-password'),
      'forgotUrl' => url('/admin/forgot-password'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
