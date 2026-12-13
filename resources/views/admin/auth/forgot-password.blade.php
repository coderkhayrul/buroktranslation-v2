@extends('layouts.panel-auth')

@section('title', 'Reset Password')
@section('portal', 'Admin')
@section('brand_url', url('/admin/login'))

@section('content')
  @include('panel-auth.forgot-form', [
      'action' => url('/admin/forgot-password'),
      'loginUrl' => url('/admin/login'),
  ])
@endsection

@section('side')
  @include('panel-auth.side-admin')
@endsection
