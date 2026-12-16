@extends('layouts.admin')

@section('title', $type->plural())

@section('content')
  @include('admin.partials.page-head', [
      'title' => $type->plural(),
      'sub' => 'Website pages with their own content and search metadata. Drafts are never public.',
      'crumbs' => ['Content' => null, $type->plural() => null],
      'actionsView' => 'admin.pages.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="pgTitle">
    <nav class="tabs-line pad" aria-label="Page type">
      @foreach (App\Enums\CmsPageType::cases() as $t)
        <a href="{{ route('admin.pages.index', ['type' => $t->value]) }}" class="tab-line @if ($t === $type) active @endif" @if ($t === $type) aria-current="page" @endif>{{ $t->plural() }} <span>{{ $counts[$t->value] }}</span></a>
      @endforeach
    </nav>

    <div class="ad-card-head pad">
      <div>
        <h2 id="pgTitle">All {{ Str::lower($type->plural()) }}</h2>
        <p class="ad-card-sub">Sorted by order, then title.</p>
      </div>
      <form method="GET" action="{{ route('admin.pages.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="type" value="{{ $type->value }}">
        <select name="status" class="form-select form-select-sm w-auto" aria-label="Status">
          <option value="">Any status</option>
          @foreach (App\Enums\ContentStatus::cases() as $s)<option value="{{ $s->value }}" @selected($filters['status'] === $s->value)>{{ $s->label() }}</option>@endforeach
        </select>
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Title or slug" aria-label="Search pages" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    @if ($pages->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-file"></i><p>No {{ Str::lower($type->plural()) }} match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Title</th>
            <th scope="col">URL</th>
            <th scope="col">Status</th>
            <th scope="col">SEO</th>
            <th scope="col">Order</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($pages as $page)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.pages.edit', $page) }}" class="o-id">{{ $page->title }}<small>Edited {{ $page->updated_at->diffForHumans() }}@if ($page->updatedBy) by {{ $page->updatedBy->name }}@endif</small></a></td>
            <td class="cell-inline"><code class="log-event">{{ $page->type->path($page->slug) }}</code></td>
            <td class="cell-inline"><span class="status {{ $page->status->badge() }}">{{ $page->status->label() }}</span></td>
            <td class="cell-inline">@if ($page->noindex)<span class="status s-off"><i class="fa-solid fa-eye-slash"></i>noindex</span>@else<span class="muted">Indexed</span>@endif</td>
            <td class="cell-inline"><span class="muted">{{ $page->sort_order }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', [
                  'item' => $page,
                  'label' => $page->title,
                  'editUrl' => route('admin.pages.edit', $page),
                  'deleteUrl' => route('admin.pages.destroy', $page),
                  'confirm' => "Remove “{$page->title}”? To keep it but take it offline, set it to Draft instead.",
              ])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $pages->firstItem() ?? 0 }}–{{ $pages->lastItem() ?? 0 }} of {{ $pages->total() }}</small>
      {{ $pages->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
