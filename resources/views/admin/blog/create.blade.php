@extends('layouts.admin')

@section('title', 'New post')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New post',
      'crumbs' => ['Blog' => route('admin.blog.index'), 'New post' => null],
  ])

  <section class="ad-card">
    @include('admin.blog.partials.form')
  </section>
@endsection
