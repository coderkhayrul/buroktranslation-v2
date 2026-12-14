@extends('layouts.admin')

@section('title', 'Linguist payouts')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Payouts',
      'sub' => 'Group approved jobs into a payout, send the money, then mark it paid.',
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Payouts' => null],
  ])

  <section class="ad-card ad-card-flush h-auto mb-3" aria-labelledby="poOwed">
    <div class="ad-card-head pad">
      <div>
        <h2 id="poOwed">Owed to linguists</h2>
        <p class="ad-card-sub">Approved jobs that aren't on a payout yet.</p>
      </div>
    </div>
    @if ($owed->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-circle-check"></i><p>Nothing owed right now.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead><tr><th scope="col">Linguist</th><th scope="col">Payout method</th><th scope="col">Jobs</th><th scope="col" class="text-end">Owed</th><th scope="col" class="col-act"><span class="visually-hidden">Action</span></th></tr></thead>
        <tbody>
          @foreach ($owed as $row)
            @php $l = $owedLinguists[$row->linguist_id] ?? null; @endphp
            @continue(! $l)
          <tr>
            <td class="cell-main">{{ $l->fullName() }}</td>
            <td class="cell-inline">@if ($l->payout_method)<i class="{{ $l->payout_method->icon() }} me-1"></i>{{ $l->payout_method->label() }}@else<span class="status s-new">Not set</span>@endif</td>
            <td class="cell-inline">{{ $row->jobs }}</td>
            <td class="num">{{ $money((int) $row->total_cents) }}</td>
            <td class="col-act">@can('create', App\Models\LinguistPayout::class)<a href="{{ route('admin.linguist-payouts.create', ['linguist' => $l->id]) }}" class="btn btn-ghost-ad btn-sm">Create payout</a>@endcan</td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>

  <section class="ad-card ad-card-flush" aria-labelledby="poTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="poTitle">Payouts</h2>
        <p class="ad-card-sub">{{ number_format($payouts->total()) }} shown</p>
      </div>
      <form method="GET" action="{{ route('admin.linguist-payouts.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Reference or linguist" aria-label="Search payouts" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter by status">
      <a href="{{ route('admin.linguist-payouts.index', array_filter(['q' => $filters['q']])) }}" class="tab-line @if (! $filters['status']) active @endif">All <span>{{ $counts['all'] }}</span></a>
      @foreach (\App\Enums\PayoutStatus::cases() as $status)
        @php $active = $filters['status'] === $status->value; @endphp
        <a href="{{ route('admin.linguist-payouts.index', array_filter(['status' => $status->value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $status->label() }} <span>{{ $counts[$status->value] ?? 0 }}</span></a>
      @endforeach
    </nav>

    @if ($payouts->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-money-bill-transfer"></i><p>No payouts here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead><tr><th scope="col">Payout</th><th scope="col">Linguist</th><th scope="col">Method</th><th scope="col" class="text-end">Amount</th><th scope="col">Status</th><th scope="col" class="col-act"><span class="visually-hidden">Open</span></th></tr></thead>
        <tbody>
          @foreach ($payouts as $payout)
          <tr>
            <td class="cell-main"><a href="{{ route('admin.linguist-payouts.show', $payout) }}" class="o-id">{{ $payout->reference }}<small>{{ $payout->created_at->timezone($tz)->format('M j, Y') }} · {{ $payout->assignments_count }} {{ \Illuminate\Support\Str::plural('job', $payout->assignments_count) }}</small></a></td>
            <td class="cell-inline">{{ $payout->linguist->fullName() }}</td>
            <td class="cell-inline"><span class="muted">{{ $payout->method?->label() ?? '—' }}</span></td>
            <td class="num">{{ $money($payout->amount_cents) }}</td>
            <td class="cell-inline"><span class="status {{ $payout->status->badge() }}">{{ $payout->status->label() }}</span>@if ($payout->paid_at)<small class="d-block muted">{{ $payout->paid_at->timezone($tz)->format('M j') }}</small>@endif</td>
            <td class="col-act"><a href="{{ route('admin.linguist-payouts.show', $payout) }}" class="row-menu" aria-label="Open payout {{ $payout->reference }}"><i class="fa-solid fa-chevron-right"></i></a></td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $payouts->firstItem() ?? 0 }}–{{ $payouts->lastItem() ?? 0 }} of {{ $payouts->total() }}</small>
      {{ $payouts->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
