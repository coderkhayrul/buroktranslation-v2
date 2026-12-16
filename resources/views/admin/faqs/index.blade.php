@extends('layouts.admin')

@section('title', 'FAQ')

@php
    $tabs = ['' => ['All', $counts['all']], 'published' => ['Published', $counts['published']], 'homepage' => ['On homepage', $counts['homepage']], 'hidden' => ['Hidden', $counts['hidden']]];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'FAQ',
      'sub' => 'Questions for the FAQ page, grouped by category. Flagged questions also appear on the homepage.',
      'crumbs' => ['Content' => null, 'FAQ' => null],
      'actionsView' => 'admin.faqs.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="fqTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="fqTitle">Questions</h2>
        <p class="ad-card-sub">By category, then sort order.</p>
      </div>
      <form method="GET" action="{{ route('admin.faqs.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <select name="category" class="form-select form-select-sm w-auto" aria-label="Category">
          <option value="">All categories</option>
          @foreach ($categories as $category)<option value="{{ $category->id }}" @selected($filters['category'] === $category->id)>{{ $category->name }}</option>@endforeach
        </select>
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Question or answer" aria-label="Search questions" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter questions">
      @foreach ($tabs as $value => [$label, $count])
        @php $active = (string) $filters['status'] === $value; @endphp
        <a href="{{ route('admin.faqs.index', array_filter(['status' => $value, 'q' => $filters['q'], 'category' => $filters['category']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $count }}</span></a>
      @endforeach
    </nav>

    @if ($faqs->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-circle-question"></i><p>No questions match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Question</th>
            <th scope="col">Category</th>
            <th scope="col">Status</th>
            <th scope="col">Order</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($faqs as $faq)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.faqs.edit', $faq) }}" class="o-id">{{ $faq->question }}<small>{{ Str::limit(strip_tags($faq->answer), 90) }}</small></a></td>
            <td class="cell-inline">{{ $faq->category?->name ?? '—' }}</td>
            <td class="cell-inline">
              @if ($faq->is_published)<span class="status s-done">Published</span>@else<span class="status s-off"><i class="fa-solid fa-eye-slash"></i>Hidden</span>@endif
              @if ($faq->show_on_homepage)<span class="system-chip"><i class="fa-solid fa-house"></i>Homepage</span>@endif
            </td>
            <td class="cell-inline"><span class="muted">{{ $faq->sort_order }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', ['item' => $faq, 'label' => $faq->question, 'editUrl' => route('admin.faqs.edit', $faq), 'deleteUrl' => route('admin.faqs.destroy', $faq), 'confirm' => 'Remove this question? To keep it but take it offline, hide it instead.'])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $faqs->firstItem() ?? 0 }}–{{ $faqs->lastItem() ?? 0 }} of {{ $faqs->total() }}</small>
      {{ $faqs->links('partials.admin.pagination') }}
    </div>
  </section>

  <section class="ad-card h-auto mt-3" aria-labelledby="fqSchema">
    <div class="ad-card-head p-0 mb-1"><h2 id="fqSchema">Homepage FAQPage schema</h2></div>
    <p class="ad-card-sub mb-3">JSON-LD built from the published homepage questions. The FAQ page uses the same format with every published question.</p>
    <pre class="log-props mb-0"><code>{{ $schema }}</code></pre>
  </section>
@endsection
