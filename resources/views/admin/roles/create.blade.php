@extends('layouts.admin')

@section('title', 'New role')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New role',
      'crumbs' => ['Admins and roles' => route('admin.admins.index'), 'Roles' => route('admin.roles.index'), 'New role' => null],
  ])

  <section class="ad-card">
    @include('admin.roles.partials.form')
  </section>
@endsection
