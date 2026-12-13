@extends('layouts.admin')

@section('title', 'Languages')

@php
    $tabs = ['' => ['All', $counts['all']], 'active' => ['Active', $counts['active']], 'inactive' => ['Hidden', $counts['inactive']], 'popular' => ['Popular', $counts['popular']]];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Languages',
      'sub' => 'Languages customers can order from and into. Hidden languages stay out of the order form.',
      'crumbs' => ['Languages' => null],
      'actionsView' => 'admin.languages.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="langTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="langTitle">All languages</h2>
        <p class="ad-card-sub">Sorted by order, then name. Popular languages are shown first on the site.</p>
      </div>
      <form method="GET" action="{{ route('admin.languages.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name or code" aria-label="Search languages" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.languages.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter languages">
      @foreach ($tabs as $value => [$label, $count])
        @php $active = (string) $filters['status'] === $value; @endphp
        <a href="{{ route('admin.languages.index', array_filter(['status' => $value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $count }}</span></a>
      @endforeach
    </nav>

    @if ($languages->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-language"></i><p>No languages match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Language</th>
            <th scope="col">Code</th>
            <th scope="col">Status</th>
            <th scope="col">Order</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($languages as $language)
          <tr>
            <td class="cell-main">
              <span class="o-id">{{ $language->name_en }}
                @if ($language->is_popular)<span class="system-chip"><i class="fa-solid fa-star"></i>Popular</span>@endif
                <small lang="{{ $language->code }}" dir="auto">{{ $language->name_native }}</small>
              </span>
            </td>
            <td class="cell-inline"><code class="log-event">{{ $language->code }}</code></td>
            <td class="cell-inline">
              @if ($language->is_active)
                <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Active</span>
              @else
                <span class="status s-off"><i class="fa-solid fa-eye-slash"></i>Hidden</span>
              @endif
            </td>
            <td class="cell-inline"><span class="muted">{{ $language->sort_order }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', [
                  'item' => $language,
                  'label' => $language->name_en,
                  'editUrl' => route('admin.languages.edit', $language),
                  'deleteUrl' => route('admin.languages.destroy', $language),
                  'confirm' => "Remove {$language->name_en}? To keep it but stop offering it, hide it instead.",
              ])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $languages->firstItem() ?? 0 }}–{{ $languages->lastItem() ?? 0 }} of {{ $languages->total() }}</small>
      {{ $languages->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
