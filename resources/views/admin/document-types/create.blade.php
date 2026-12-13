@extends('layouts.admin')

@section('title', 'Add document type')

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Add document type',
      'crumbs' => ['Document types' => route('admin.document-types.index'), 'Add document type' => null],
  ])

  <section class="ad-card">
    @include('admin.document-types.partials.form')
  </section>
@endsection
