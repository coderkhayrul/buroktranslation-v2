@extends('layouts.admin')

@section('title', 'Edit media')

@php $tz = config('app.display_timezone', 'UTC'); $used = $usage['pages'] + $usage['posts']; @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $item->title ?: $item->original_name,
      'sub' => 'Uploaded '.$item->created_at->timezone($tz)->format('M j, Y').($item->uploadedBy ? ' by '.$item->uploadedBy->name : ''),
      'crumbs' => ['Media library' => route('admin.media.index'), 'Edit' => null],
  ])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="mdDetails">
        <div class="ad-card-head p-0 mb-3"><h2 id="mdDetails">Details</h2></div>
        <form method="POST" action="{{ route('admin.media.update', $item) }}" class="ad-form" novalidate>
          @csrf
          @method('PUT')
          <div class="row g-3">
            @include('admin.settings.partials.field', ['name' => 'alt', 'label' => 'Alt text', 'col' => 'col-12', 'value' => $item->alt, 'optional' => true, 'maxCount' => 125, 'hint' => 'Describe what the image shows. Leave empty for purely decorative images.', 'attrs' => ['maxlength' => 255]])
            @include('admin.settings.partials.field', ['name' => 'title', 'label' => 'Title', 'col' => 'col-12', 'value' => $item->title, 'optional' => true, 'hint' => 'A label for the library. Not shown on the site.', 'attrs' => ['maxlength' => 150]])
          </div>
          <div class="ad-form-actions">
            <button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save details</button>
            <a href="{{ route('admin.media.index') }}" class="btn btn-ghost-ad">Back to library</a>
          </div>
        </form>
      </section>

      @can('delete', $item)
      <section class="ad-card h-auto mt-3" aria-labelledby="mdDelete">
        <div class="ad-card-head p-0 mb-1"><h2 id="mdDelete">Remove file</h2></div>
        <p class="ad-card-sub mb-3">@if ($used > 0)Used as an image on {{ $usage['pages'] }} {{ Str::plural('page', $usage['pages']) }} and {{ $usage['posts'] }} {{ Str::plural('post', $usage['posts']) }}. They will show no image after it is removed.@else Not used by any page or post.@endif</p>
        <form method="POST" action="{{ route('admin.media.destroy', $item) }}" data-confirm="Remove this file? This can’t be undone.">
          @csrf
          @method('DELETE')
          <button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-trash-can"></i>Remove file</button>
        </form>
      </section>
      @endcan
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="mdPreview">
        <div class="ad-card-head p-0 mb-3"><h2 id="mdPreview">Preview</h2></div>
        @if ($item->isImage())
          <img src="{{ $item->url() }}" alt="{{ $item->alt ?? '' }}" class="img-fluid rounded mb-3">
        @endif
        <ul class="sys-list list-unstyled">
          <li><span>File</span><span class="text-end text-break">{{ $item->original_name }}</span></li>
          <li><span>Type</span><span class="text-end">{{ $item->mime_type }}</span></li>
          <li><span>Size</span><span class="text-end">{{ $item->humanSize() }}</span></li>
          @if ($item->width)<li><span>Dimensions</span><span class="text-end">{{ $item->width }} × {{ $item->height }} px</span></li>@endif
          <li><span>URL</span><span class="text-end text-break"><a href="{{ $item->url() }}" target="_blank" rel="noopener">{{ $item->url() }}</a></span></li>
        </ul>
      </section>
    </div>
  </div>
@endsection
