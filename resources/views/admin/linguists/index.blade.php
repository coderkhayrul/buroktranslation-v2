@extends('layouts.admin')

@section('title', 'Linguists')

@php
    $query = fn (array $change): array => array_filter([...['q' => $filters['q'], 'status' => $filters['status'], 'language' => $filters['language'], 'available' => $filters['available'] === null ? null : (int) $filters['available']], ...$change], fn ($v) => $v !== null && $v !== '');
    $initials = fn (\App\Models\Linguist $l): string => mb_strtoupper(mb_substr($l->first_name, 0, 1).mb_substr($l->last_name, 0, 1));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Linguists',
      'sub' => 'Approved translators, their language pairs, capacity and availability.',
      'crumbs' => ['Linguists' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="lgTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="lgTitle">All linguists</h2>
        <p class="ad-card-sub">{{ number_format($linguists->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.linguists.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name or email" aria-label="Search linguists" maxlength="100"></div>
        <select name="language" class="form-select" aria-label="Filter by language">
          <option value="">Any language</option>
          @foreach ($languages as $language)<option value="{{ $language->id }}" @selected($filters['language'] === $language->id)>{{ $language->name_en }}</option>@endforeach
        </select>
        <select name="available" class="form-select" aria-label="Filter by availability">
          <option value="">Any availability</option>
          <option value="1" @selected($filters['available'] === true)>Available</option>
          <option value="0" @selected($filters['available'] === false)>Away</option>
        </select>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if ($filters['q'] || $filters['language'] || $filters['available'] !== null)<a href="{{ route('admin.linguists.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      <a href="{{ route('admin.linguists.index', $query(['status' => null])) }}" class="tab-line @if (! $filters['status']) active @endif" @if (! $filters['status']) aria-current="page" @endif>All <span>{{ $counts['all'] }}</span></a>
      @foreach (\App\Enums\LinguistStatus::cases() as $status)
        @php $active = $filters['status'] === $status->value; @endphp
        <a href="{{ route('admin.linguists.index', $query(['status' => $status->value])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $status->label() }} <span>{{ $counts[$status->value] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($linguists->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-user-pen"></i><p>No linguists match this view. New linguists come from <a href="{{ route('admin.linguist-applications.index') }}">Applications</a>.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Linguist</th>
            <th scope="col">Language pairs</th>
            <th scope="col">Capacity</th>
            <th scope="col">Rates</th>
            <th scope="col">NDA</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($linguists as $linguist)
          <tr>
            <td><span class="o-cust"><span class="o-av" aria-hidden="true">{{ $initials($linguist) }}</span><span><strong><a href="{{ route('admin.linguists.show', $linguist) }}">{{ $linguist->fullName() }}</a></strong><small>{{ $linguist->email }}</small></span></span></td>
            <td class="cell-main wrap">
              <span class="muted">{{ $linguist->languagePairs->take(3)->map->label()->implode(', ') ?: 'None yet' }}@if ($linguist->languagePairs->count() > 3) +{{ $linguist->languagePairs->count() - 3 }}@endif</span>
            </td>
            <td class="cell-inline"><span class="muted">{{ $linguist->weekly_capacity_pages ? $linguist->weekly_capacity_pages.' pages/week' : 'Not set' }}</span><small class="d-block muted">{{ $linguist->active_assignments_count }} open {{ \Illuminate\Support\Str::plural('job', $linguist->active_assignments_count) }}</small></td>
            <td class="cell-inline"><span class="muted">
              @if ($linguist->page_rate_micros){{ \App\Services\Pricing\Money::displayRate($linguist->page_rate_micros) }}/page @endif
              @if ($linguist->word_rate_micros)<span class="d-block">{{ \App\Services\Pricing\Money::displayRate($linguist->word_rate_micros) }}/word</span>@endif
              @if (! $linguist->page_rate_micros && ! $linguist->word_rate_micros) Not set @endif
            </span></td>
            <td class="cell-inline">@if ($linguist->hasSignedNda())<span class="status s-done"><i class="fa-solid fa-file-signature"></i>Signed</span>@else<span class="status s-new"><i class="fa-solid fa-hourglass-half"></i>Missing</span>@endif</td>
            <td class="cell-inline">
              <span class="status {{ $linguist->status->badgeClass() }}">{{ $linguist->status->label() }}</span>
              @if ($linguist->isApproved())<small class="d-block {{ $linguist->is_available ? 'text-success' : 'muted' }}"><i class="fa-solid fa-circle fa-2xs"></i> {{ $linguist->is_available ? 'Available' : 'Away' }}</small>@endif
            </td>
            <td class="col-act"><a href="{{ route('admin.linguists.show', $linguist) }}" class="row-menu" aria-label="Open {{ $linguist->fullName() }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $linguists->firstItem() ?? 0 }}–{{ $linguists->lastItem() ?? 0 }} of {{ $linguists->total() }}</small>
      {{ $linguists->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
