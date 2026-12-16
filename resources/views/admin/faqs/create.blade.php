@extends('layouts.admin')

@section('title', 'Add question')

@section('content')
  @include('admin.partials.page-head', ['title' => 'Add question', 'crumbs' => ['FAQ' => route('admin.faqs.index'), 'Add question' => null]])

  <section class="ad-card">
    @include('admin.faqs.partials.form')
  </section>
@endsection
