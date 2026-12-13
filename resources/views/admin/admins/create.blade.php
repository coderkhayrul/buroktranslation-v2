@extends('layouts.admin')

@section('title', 'Add admin')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Add admin',
      'sub' => 'Create a sign-in for a new team member.',
      'crumbs' => ['Admins and roles' => route('admin.admins.index'), 'Add admin' => null],
  ])

  <section class="ad-card">
    @include('admin.admins.partials.form')
  </section>
@endsection
