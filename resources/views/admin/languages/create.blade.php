@extends('layouts.admin')

@section('title', 'Add language')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Add language',
      'crumbs' => ['Languages' => route('admin.languages.index'), 'Add language' => null],
  ])

  <section class="ad-card">
    @include('admin.languages.partials.form')
  </section>
@endsection
