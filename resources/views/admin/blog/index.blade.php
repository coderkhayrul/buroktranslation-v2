@extends('layouts.admin')

@section('title', 'Blog')

@php
    $tz = config('app.display_timezone', 'UTC');
    $tabs = ['' => ['All', $counts['all']], 'published' => ['Published', $counts['published']], 'draft' => ['Drafts', $counts['draft']]];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Blog',
      'sub' => 'Articles with their own search metadata and Article schema.',
      'crumbs' => ['Content' => null, 'Blog' => null],
      'actionsView' => 'admin.blog.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="blTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="blTitle">Posts</h2>
        <p class="ad-card-sub">Scheduled and published posts by date; drafts first.</p>
      </div>
      <form method="GET" action="{{ route('admin.blog.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <select name="category" class="form-select form-select-sm w-auto" aria-label="Category">
          <option value="">All categories</option>
          @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Title or slug" aria-label="Search posts" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter posts">
      @foreach ($tabs as $value => [$label, $count])
        @php $active = (string) $filters['status'] === $value; @endphp
        <a href="{{ route('admin.blog.index', array_filter(['status' => $value, 'q' => $filters['q'], 'category' => $filters['category']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $count }}</span></a>
      @endforeach
    </nav>

    @if ($posts->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-newspaper"></i><p>No posts match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Title</th>
            <th scope="col">Category</th>
            <th scope="col">Status</th>
            <th scope="col">Published</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($posts as $post)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.blog.edit', $post) }}" class="o-id">{{ $post->title }}<small>/blog/{{ $post->slug }}@if ($post->author) · {{ $post->author->name }}@endif</small></a></td>
            <td class="cell-inline">{{ $post->category?->name ?? '—' }}</td>
            <td class="cell-inline">
              <span class="status {{ $post->status->badge() }}">{{ $post->status->label() }}</span>
              @if ($post->status === App\Enums\ContentStatus::Published && $post->published_at?->isFuture())<span class="status s-review">Scheduled</span>@endif
              @if ($post->noindex)<span class="status s-off">noindex</span>@endif
            </td>
            <td class="cell-inline"><span class="muted">{{ $post->published_at?->timezone($tz)->format('M j, Y') ?? '—' }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', [
                  'item' => $post,
                  'label' => $post->title,
                  'editUrl' => route('admin.blog.edit', $post),
                  'deleteUrl' => route('admin.blog.destroy', $post),
                  'confirm' => "Remove “{$post->title}”? To take it offline but keep it, set it to Draft instead.",
              ])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $posts->firstItem() ?? 0 }}–{{ $posts->lastItem() ?? 0 }} of {{ $posts->total() }}</small>
      {{ $posts->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
