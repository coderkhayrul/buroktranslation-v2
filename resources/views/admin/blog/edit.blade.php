@extends('layouts.admin')

@section('title', 'Edit post')

@section('content')
  @include('admin.partials.page-head', [
      'title' => $post->title,
      'sub' => $post->url(),
      'crumbs' => ['Blog' => route('admin.blog.index'), 'Edit' => null],
  ])

  <section class="ad-card">
    @include('admin.blog.partials.form')
  </section>

  <section class="ad-card h-auto mt-3" aria-labelledby="blSchema">
    <div class="ad-card-head p-0 mb-1"><h2 id="blSchema">Article schema</h2></div>
    <p class="ad-card-sub mb-3">JSON-LD added to the post page, built from the saved post.</p>
    <pre class="log-props mb-0"><code>{{ $schema }}</code></pre>
  </section>
@endsection
