@extends('layouts.admin')

@section('title', 'Media library')

@php $tz = config('app.display_timezone', 'UTC'); @endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Media library',
      'sub' => 'Images and files for pages, blog posts and social sharing. Files are stored under random names.',
      'crumbs' => ['Content' => null, 'Media library' => null],
  ])

  @include('admin.partials.flash', ['keys' => ['files', 'files.*']])

  @can('create', App\Models\Media::class)
  <section class="ad-card h-auto mb-3" aria-labelledby="mdUpload">
    <div class="ad-card-head p-0 mb-3">
      <div>
        <h2 id="mdUpload">Upload files</h2>
        <p class="ad-card-sub">JPG, PNG, WebP, GIF or PDF. Up to 10 files, 5 MB each.</p>
      </div>
    </div>
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="ad-form" novalidate data-busy>
      @csrf
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="f_files">Files</label>
          <input type="file" class="form-control @error('files') is-invalid @enderror @error('files.*') is-invalid @enderror" id="f_files" name="files[]" multiple required accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,image/jpeg,image/png,image/webp,image/gif,application/pdf">
          @error('files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
          @foreach ($errors->get('files.*') as $messages)<div class="invalid-feedback d-block">{{ $messages[0] }}</div>@endforeach
        </div>
        @include('admin.settings.partials.field', ['name' => 'alt', 'label' => 'Alt text', 'optional' => true, 'hint' => 'Describes the image for screen readers and search engines. Applied to every file in this upload.', 'attrs' => ['maxlength' => 255]])
      </div>
      <div class="ad-form-actions">
        <button type="submit" class="btn btn-brand" data-busy="Uploading…"><i class="fa-solid fa-cloud-arrow-up"></i>Upload</button>
      </div>
    </form>
  </section>
  @endcan

  <section class="ad-card ad-card-flush" aria-labelledby="mdTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="mdTitle">All files</h2>
        <p class="ad-card-sub">{{ $items->total() }} {{ Str::plural('file', $items->total()) }}</p>
      </div>
      <form method="GET" action="{{ route('admin.media.index') }}" class="filter-bar" role="search">
        @if ($filters['type'])<input type="hidden" name="type" value="{{ $filters['type'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="File name or alt text" aria-label="Search media" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.media.index', array_filter(['type' => $filters['type']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter media">
      @foreach (['' => 'All'] + $types as $value => $label)
        @php $active = (string) $filters['type'] === (string) $value; @endphp
        <a href="{{ route('admin.media.index', array_filter(['type' => $value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }}</a>
      @endforeach
    </nav>

    @if ($items->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-photo-film"></i><p>No files match this view.</p></div>
    @else
    <div class="pad">
      <div class="row g-3">
        @foreach ($items as $item)
        <div class="col-6 col-md-4 col-xl-3">
          <a href="{{ route('admin.media.edit', $item) }}" class="ad-card h-100 d-block text-reset text-decoration-none p-2">
            <span class="d-flex align-items-center justify-content-center bg-body-tertiary rounded overflow-hidden" style="aspect-ratio: 4 / 3;">
              @if ($item->isImage())
                <img src="{{ $item->url() }}" alt="{{ $item->alt ?? '' }}" loading="lazy" class="w-100 h-100" style="object-fit: cover;">
              @else
                <i class="fa-regular fa-file-pdf fa-2x muted" aria-hidden="true"></i>
              @endif
            </span>
            <span class="d-block mt-2 text-truncate"><strong>{{ $item->title ?: $item->original_name }}</strong></span>
            <small class="d-block muted">{{ strtoupper($item->extension) }} · {{ $item->humanSize() }}@if ($item->width) · {{ $item->width }}×{{ $item->height }}@endif</small>
            @if ($item->isImage() && blank($item->alt))<small class="d-block text-warning"><i class="fa-solid fa-triangle-exclamation"></i> No alt text</small>@endif
          </a>
        </div>
        @endforeach
      </div>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} of {{ $items->total() }}</small>
      {{ $items->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
