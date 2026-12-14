@extends('layouts.linguist')

@section('title', 'Dashboard')

@php
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $hour = now(config('app.display_timezone'))->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
@endphp

@section('content')
  @include('linguist.partials.page-head', [
      'title' => $greeting.', '.$linguist->first_name,
      'sub' => 'Here is your work for this week.',
      'actionsView' => 'linguist.partials.actions-dashboard',
  ])

  @if (! $linguist->hasSignedNda())
    <div class="ad-flash warn mb-3"><i class="fa-solid fa-file-signature"></i><p>We don't have your signed NDA on file yet. Email it to <a href="mailto:linguists@buroktranslation.com">linguists@buroktranslation.com</a>.</p></div>
  @endif
  @if (! $linguist->payout_method)
    <div class="ad-flash warn mb-3"><i class="fa-solid fa-building-columns"></i><p>Add a <a href="{{ route('linguist.payouts.index') }}#method">payout method</a> so we can pay you.</p></div>
  @endif

  <div class="row g-3 g-xl-4 mb-3">
    <div class="col-sm-6 col-xl-3">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-briefcase"></i></span><span class="kpi-label">Open assignments</span></div>
        <div class="kpi-value">{{ ($counts['accepted'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['revision_requested'] ?? 0) }}</div>
        <div class="kpi-foot"><small class="muted">{{ $counts['delivered'] ?? 0 }} waiting for review</small></div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-envelope-open-text"></i></span><span class="kpi-label">New offers</span></div>
        <div class="kpi-value">{{ $counts['offered'] ?? 0 }}</div>
        <div class="kpi-foot"><a href="{{ route('linguist.assignments.index', ['tab' => 'offered']) }}" class="small">Review offers</a></div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></span><span class="kpi-label">Earned this month</span></div>
        <div class="kpi-value">{{ $money($earnings['month_cents']) }}</div>
        <div class="kpi-foot"><small class="muted">{{ $earnings['month_jobs'] }} approved {{ \Illuminate\Support\Str::plural('job', $earnings['month_jobs']) }}</small></div>
      </div>
    </div>
    <div class="col-sm-6 col-xl-3">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid fa-hourglass-half"></i></span><span class="kpi-label">Not paid yet</span></div>
        <div class="kpi-value">{{ $money($earnings['pending_cents']) }}</div>
        <div class="kpi-foot"><small class="muted">{{ $money($earnings['paid_cents']) }} paid so far</small></div>
      </div>
    </div>
  </div>

  <div class="row g-3 g-xl-4">
    <div class="col-xl-8">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="dbActive">
        <div class="ad-card-head pad">
          <div><h2 id="dbActive">Active assignments</h2><p class="ad-card-sub">Soonest deadline first.</p></div>
          <a href="{{ route('linguist.assignments.index') }}" class="btn btn-ghost-ad btn-sm">All</a>
        </div>
        @if ($active->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-mug-hot"></i><p>No active work right now.@unless ($linguist->is_available) You are set to away, so we won't send offers.@endunless</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Deadline</th><th scope="col">Status</th><th scope="col" class="col-act"><span class="visually-hidden">Open</span></th></tr></thead>
            <tbody>
              @foreach ($active as $a)
              <tr>
                <td class="cell-main"><a href="{{ route('linguist.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}<small>{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }} · {{ $money($a->payout_cents) }}</small></a></td>
                <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
                <td class="cell-inline">@include('linguist.partials.due', ['assignment' => $a])</td>
                <td class="cell-inline"><span class="status {{ $a->status->badge() }}"><i class="fa-solid {{ $a->status->icon() }}"></i>{{ $a->status->label() }}</span></td>
                <td class="col-act"><a href="{{ route('linguist.assignments.show', $a) }}" class="row-menu" aria-label="Open {{ $a->order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @endif
      </section>
    </div>

    <div class="col-xl-4">
      <section class="ad-card h-auto" aria-labelledby="dbCap">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="dbCap">Weekly capacity</h2>
          <a href="{{ route('linguist.profile.edit') }}" class="btn btn-ghost-ad btn-sm">Change</a>
        </div>
        @include('linguist.partials.capacity', ['load' => $load])
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="dbEarn">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="dbEarn">Earnings</h2>
          <a href="{{ route('linguist.payouts.index') }}" class="btn btn-ghost-ad btn-sm">Ledger</a>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>This month</span><span class="text-end">{{ $money($earnings['month_cents']) }}</span></li>
          <li><span>Not paid yet</span><span class="text-end">{{ $money($earnings['pending_cents']) }}</span></li>
          <li><span>Paid</span><span class="text-end">{{ $money($earnings['paid_cents']) }}</span></li>
        </ul>
      </section>
    </div>
  </div>
@endsection
