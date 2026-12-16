@extends('layouts.admin')

@section('title', 'Edit '.$page->title)

@section('content')
  @include('admin.partials.page-head', [
      'title' => $page->title,
      'sub' => $page->url(),
      'crumbs' => [$page->type->plural() => route('admin.pages.index', ['type' => $page->type->value]), 'Edit' => null],
  ])

  <section class="ad-card">
    @include('admin.pages.partials.form')
  </section>
@endsection
