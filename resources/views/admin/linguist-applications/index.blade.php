@extends('layouts.admin')

@section('title', 'Linguist applications')

@php
    $tz = config('app.display_timezone', 'UTC');
    $initials = fn (string $name): string => mb_strtoupper(collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode(''));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Applications',
      'sub' => 'People who applied on the "Become a translator" page.',
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Applications' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="apTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="apTitle">{{ \App\Enums\LinguistApplicationStatus::tryFrom($filters['status'])?->label() ?? 'All' }} applications</h2>
        <p class="ad-card-sub">{{ number_format($applications->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.linguist-applications.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Name, email or reference" aria-label="Search applications" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.linguist-applications.index', ['status' => $filters['status']]) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      @foreach ($statuses as $status)
        @php $active = $filters['status'] === $status->value; @endphp
        <a href="{{ route('admin.linguist-applications.index', array_filter(['status' => $status->value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $status->label() }} <span>{{ $counts[$status->value] ?? 0 }}</span></a>
      @endforeach
      @php $active = $filters['status'] === 'all'; @endphp
      <a href="{{ route('admin.linguist-applications.index', array_filter(['status' => 'all', 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>All <span>{{ $counts['all'] }}</span></a>
    </nav>

    @if ($applications->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-inbox"></i><p>No applications here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Applicant</th>
            <th scope="col">Language pairs</th>
            <th scope="col">Experience</th>
            <th scope="col">Applied</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($applications as $application)
          <tr>
            <td><span class="o-cust"><span class="o-av" aria-hidden="true">{{ $initials($application->full_name) }}</span><span><strong><a href="{{ route('admin.linguist-applications.show', $application) }}">{{ $application->full_name }}</a></strong><small>{{ $application->email }}</small></span></span></td>
            <td class="cell-main wrap"><span class="muted">{{ $application->pairLabels()->take(3)->implode(', ') }}@if ($application->pairLabels()->count() > 3) +{{ $application->pairLabels()->count() - 3 }}@endif</span></td>
            <td class="cell-inline"><span class="muted">{{ $application->experience->label() }}</span><small class="d-block muted">{{ $application->weekly_hours }} h/week · {{ $application->country }}</small></td>
            <td class="cell-inline"><span class="o-id">{{ $application->reference }}<small>{{ $application->created_at->timezone($tz)->format('M j, Y') }}</small></span></td>
            <td class="cell-inline"><span class="status {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
            <td class="col-act"><a href="{{ route('admin.linguist-applications.show', $application) }}" class="row-menu" aria-label="Open application {{ $application->reference }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $applications->firstItem() ?? 0 }}–{{ $applications->lastItem() ?? 0 }} of {{ $applications->total() }}</small>
      {{ $applications->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
