@extends('layouts.admin')

@section('title', 'Reviews')

@php
    $tz = config('app.display_timezone', 'UTC');
    $tabs = \App\Services\Reviews\ReviewService::TABS;
    $stars = fn (int $n): string => str_repeat('★', $n).str_repeat('☆', 5 - $n);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Reviews',
      'sub' => 'Customers review delivered orders. Nothing is public until you publish it.',
      'crumbs' => ['Customers' => route('admin.customers.index'), 'Reviews' => null],
  ])

  @include('admin.partials.flash', ['keys' => ['review']])

  <section class="ad-card ad-card-flush" aria-labelledby="rvTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="rvTitle">{{ $tabs[$filters['tab']] }} reviews</h2>
        <p class="ad-card-sub">{{ number_format($reviews->total()) }} shown @if ($counts['approved'] > 0)· published average <span class="rating-chip"><i class="fa-solid fa-star"></i>{{ number_format($counts['average'], 1) }}</span>@endif</p>
      </div>
      <form method="GET" action="{{ route('admin.reviews.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
        <select name="rating" class="form-select form-select-sm" aria-label="Filter by rating" onchange="this.form.submit()">
          <option value="">All ratings</option>
          @for ($r = 5; $r >= 1; $r--)<option value="{{ $r }}" @selected($filters['rating'] === $r)>{{ $r }} {{ $r === 1 ? 'star' : 'stars' }}</option>@endfor
        </select>
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Text, name or order" aria-label="Search reviews" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'] || $filters['rating'])<a href="{{ route('admin.reviews.index', ['tab' => $filters['tab']]) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter reviews">
      @foreach ($tabs as $key => $label)
        @php $active = $filters['tab'] === $key; @endphp
        <a href="{{ route('admin.reviews.index', array_filter(['tab' => $key, 'q' => $filters['q'], 'rating' => $filters['rating']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($reviews->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-star"></i><p>No reviews here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Review</th>
            <th scope="col">Rating</th>
            <th scope="col">Order</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($reviews as $review)
          <tr>
            <td class="cell-main" style="max-width: 420px;">
              <a href="{{ route('admin.reviews.show', $review) }}" class="o-id">{{ $review->title }}<small>{{ $review->author_name }} · {{ $review->created_at->timezone($tz)->format('M j, Y') }}</small></a>
              <small class="d-block muted text-truncate">{{ \Illuminate\Support\Str::limit($review->body, 120) }}</small>
            </td>
            <td class="cell-inline"><span class="text-warning" aria-label="{{ $review->rating }} out of 5 stars">{{ $stars($review->rating) }}</span></td>
            <td class="cell-inline">{{ $review->order?->number }}<small class="d-block muted">{{ implode(' · ', array_slice($service->tags($review), 0, 2)) }}</small></td>
            <td class="cell-inline"><span class="status {{ $review->status->badge() }}">{{ $review->status->label() }}</span>@if ($review->is_featured)<small class="d-block muted"><i class="fa-solid fa-star"></i> Featured</small>@endif @if ($review->reply)<small class="d-block muted"><i class="fa-regular fa-comment"></i> Replied</small>@endif</td>
            <td class="col-act">
              @can('moderate', $review)
                @if ($review->status !== \App\Enums\ReviewStatus::Approved)
                <form method="POST" action="{{ route('admin.reviews.moderate', $review) }}" class="d-inline">
                  @csrf
                  <input type="hidden" name="action" value="approve">
                  <button type="submit" class="row-menu" aria-label="Publish the review of {{ $review->order?->number }}" title="Publish"><i class="fa-solid fa-check"></i></button>
                </form>
                @endif
              @endcan
              <a href="{{ route('admin.reviews.show', $review) }}" class="row-menu" aria-label="Open the review of {{ $review->order?->number }}"><i class="fa-solid fa-chevron-right"></i></a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $reviews->firstItem() ?? 0 }}–{{ $reviews->lastItem() ?? 0 }} of {{ $reviews->total() }}</small>
      {{ $reviews->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
