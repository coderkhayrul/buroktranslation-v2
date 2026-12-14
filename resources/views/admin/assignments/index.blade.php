@extends('layouts.admin')

@section('title', 'Assignments')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = ['active' => 'Open', 'offered' => 'Offered', 'delivered' => 'Delivered', 'revision_requested' => 'Revision', 'completed' => 'Completed', 'all' => 'All'];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Assignments',
      'sub' => 'Orders sent to linguists, from offer to approved delivery.',
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Assignments' => null],
      'actionsView' => 'admin.assignments.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="asTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="asTitle">{{ $tabs[$filters['status']] ?? \App\Enums\AssignmentStatus::tryFrom((string) $filters['status'])?->label() ?? 'All' }} assignments</h2>
        <p class="ad-card-sub">{{ number_format($assignments->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.assignments.index') }}" class="filter-bar" role="search">
        <input type="hidden" name="status" value="{{ $filters['status'] }}">
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Order, customer or linguist" aria-label="Search assignments" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.assignments.index', ['status' => $filters['status']]) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      @foreach ($tabs as $key => $label)
        @php $active = $filters['status'] === $key; @endphp
        <a href="{{ route('admin.assignments.index', array_filter(['status' => $key, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($assignments->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-briefcase"></i><p>No assignments here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Order</th>
            <th scope="col">Linguist</th>
            <th scope="col">Pair</th>
            <th scope="col">Due</th>
            <th scope="col" class="text-end">Pay</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Open</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($assignments as $a)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}<small>{{ $a->order->customer_name }}</small></a></td>
            <td class="cell-inline">{{ $a->linguist->fullName() }}</td>
            <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span><small class="d-block muted">{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }}</small></td>
            <td class="cell-inline"><span class="{{ $a->isOverdue() ? 'text-danger' : 'muted' }}">{{ $a->due_at->timezone($tz)->format('M j, g:i A') }}</span>@if ($a->isOverdue())<small class="d-block text-danger">Overdue</small>@endif</td>
            <td class="num">{{ $money($a->payout_cents) }}</td>
            <td class="cell-inline"><span class="status {{ $a->status->badge() }}"><i class="fa-solid {{ $a->status->icon() }}"></i>{{ $a->status->label() }}</span></td>
            <td class="col-act"><a href="{{ route('admin.assignments.show', $a) }}" class="row-menu" aria-label="Open assignment for {{ $a->order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $assignments->firstItem() ?? 0 }}–{{ $assignments->lastItem() ?? 0 }} of {{ $assignments->total() }}</small>
      {{ $assignments->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
