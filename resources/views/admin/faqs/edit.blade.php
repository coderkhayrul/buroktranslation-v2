@extends('layouts.admin')

@section('title', 'Edit question')

@section('content')
  @include('admin.partials.page-head', ['title' => 'Edit question', 'crumbs' => ['FAQ' => route('admin.faqs.index'), 'Edit' => null]])

  <section class="ad-card">
    @include('admin.faqs.partials.form')
  </section>
@endsection
