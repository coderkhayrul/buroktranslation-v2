@extends('layouts.admin')

@section('title', 'Activity log')

@php
    $tz = config('app.display_timezone', config('app.timezone'));
    $tabUrl = fn (?string $category): string => route('admin.activity-logs.index', array_filter([
        'category' => $category,
        'q' => $filters['q'],
        'from' => $filters['from'],
        'to' => $filters['to'],
    ]));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Activity log',
      'sub' => 'Sign-ins, access changes and other critical events. Entries cannot be edited or deleted.',
      'crumbs' => ['Activity log' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="logTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="logTitle">Events</h2>
        <p class="ad-card-sub">Times shown in {{ $tz }}</p>
      </div>
      <form method="GET" action="{{ route('admin.activity-logs.index') }}" class="filter-bar" role="search">
        @if ($filters['category'])<input type="hidden" name="category" value="{{ $filters['category']->value }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Event, text or IP" aria-label="Search the activity log" maxlength="100"></div>
        <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control form-control-ad" aria-label="From date">
        <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control form-control-ad" aria-label="To date">
        <button type="submit" class="btn btn-ghost-ad btn-sm">Filter</button>
        @if ($filters['q'] || $filters['from'] || $filters['to'] || $filters['category'])
          <a href="{{ route('admin.activity-logs.index') }}" class="btn btn-ghost-ad btn-sm">Clear</a>
        @endif
      </form>
    </div>

    @if ($errors->any())
      <div class="pad pb-3"><div class="ad-flash error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><p>{{ $errors->first() }}</p></div></div>
    @endif

    <nav class="tabs-line pad" aria-label="Filter by category">
      <a href="{{ $tabUrl(null) }}" class="tab-line @if (! $filters['category']) active @endif" @if (! $filters['category']) aria-current="page" @endif>All <span>{{ number_format($counts['all'] ?? 0) }}</span></a>
      @foreach ($categories as $category)
        <a href="{{ $tabUrl($category->value) }}" class="tab-line @if ($filters['category'] === $category) active @endif" @if ($filters['category'] === $category) aria-current="page" @endif>{{ $category->label() }} <span>{{ number_format($counts[$category->value] ?? 0) }}</span></a>
      @endforeach
    </nav>

    @if ($logs->isEmpty())
      <div class="tbl-empty"><i class="fa-regular fa-folder-open"></i><p>No events match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">When</th>
            <th scope="col">Category</th>
            <th scope="col">Event</th>
            <th scope="col">By</th>
            <th scope="col">IP address</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($logs as $log)
          <tr>
            <td class="cell-inline">
              <span class="o-due" title="{{ $log->created_at->timezone($tz)->format('M j, Y g:i:s A T') }}"><i class="fa-regular fa-clock"></i>{{ $log->created_at->timezone($tz)->format('M j, g:i A') }}</span>
            </td>
            <td class="cell-inline">
              <span class="status {{ $log->category->badgeClass() }}"><i class="fa-solid {{ $log->category->icon() }}"></i>{{ $log->category->label() }}</span>
            </td>
            <td class="cell-main wrap">
              <span class="log-desc">{{ $log->description }}</span>
              <span class="d-block log-event">{{ $log->event }}</span>
              @if ($log->properties)
              <details class="log-props">
                <summary>Details</summary>
                <pre>{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
              </details>
              @endif
            </td>
            <td class="cell-stack">
              <span class="o-cust"><span><strong>{{ $log->causerName() }}</strong><small>{{ $log->causerKind() }}</small></span></span>
            </td>
            <td class="cell-inline"><span class="muted">{{ $log->ip_address ?? '—' }}</span></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} of {{ number_format($logs->total()) }}</small>
      {{ $logs->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
