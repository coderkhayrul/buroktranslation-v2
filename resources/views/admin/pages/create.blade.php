@extends('layouts.admin')

@section('title', 'Add '.Str::lower($page->type->label()))

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Add '.Str::lower($page->type->label()),
      'crumbs' => [$page->type->plural() => route('admin.pages.index', ['type' => $page->type->value]), 'Add' => null],
  ])

  <section class="ad-card">
    @include('admin.pages.partials.form')
  </section>
@endsection
