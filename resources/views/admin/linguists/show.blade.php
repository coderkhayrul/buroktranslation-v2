@extends('layouts.admin')

@section('title', $linguist->fullName())

@php
    $money = fn (int $cents): string => \App\Services\Pricing\Money::display($cents);
    $rate = fn (?int $m): string => $m ? \App\Services\Pricing\Money::displayRate($m) : 'Not set';
    $tz = config('app.display_timezone', 'UTC');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => $linguist->fullName(),
      'sub' => $linguist->email,
      'crumbs' => ['Linguists' => route('admin.linguists.index'), $linguist->fullName() => null],
      'actionsView' => 'admin.linguists.partials.actions-show',
  ])

  @include('admin.partials.flash', ['keys' => ['reason']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card h-auto" aria-labelledby="lgProfile">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="lgProfile">Profile</h2>
          <span class="status {{ $linguist->status->badgeClass() }}">{{ $linguist->status->label() }}</span>
        </div>
        @if ($linguist->isSuspended() && $linguist->suspension_reason)
          <div class="ad-flash warn mb-3"><i class="fa-solid fa-triangle-exclamation"></i><p>Suspended: {{ $linguist->suspension_reason }}</p></div>
        @endif
        <ul class="sys-list list-unstyled">
          <li><span>Language pairs</span><span class="text-end">{!! $linguist->languagePairs->map(fn ($p) => e($p->label()))->implode('<br>') ?: '<span class="muted">None yet</span>' !!}</span></li>
          <li><span>Specializations</span><span class="text-end">{{ \App\Enums\Specialization::labels($linguist->specializations) ?: '—' }}</span></li>
          <li><span>Country</span><span class="text-end">{{ $linguist->country ?? '—' }}</span></li>
          <li><span>Phone</span><span class="text-end">{{ $linguist->phone ?? '—' }}</span></li>
          <li><span>Rates</span><span class="text-end">{{ $rate($linguist->page_rate_micros) }} per page · {{ $rate($linguist->word_rate_micros) }} per word</span></li>
          <li><span>NDA</span><span class="text-end">@if ($linguist->hasSignedNda())<span class="status s-done"><i class="fa-solid fa-file-signature"></i>Signed {{ $linguist->nda_signed_at->timezone($tz)->format('M j, Y') }}</span>@else<span class="status s-new">Missing</span>@endif</span></li>
          <li><span>Availability</span><span class="text-end">{{ $linguist->is_available ? 'Available' : 'Away' }}</span></li>
          <li><span>Payout method</span><span class="text-end">{{ $linguist->payout_method?->label() ?? 'Not set' }}</span></li>
          <li><span>Joined</span><span class="text-end">{{ $linguist->created_at->timezone($tz)->format('M j, Y') }}@if ($linguist->approver)<small class="d-block muted">Approved by {{ $linguist->approver->name }}</small>@endif</span></li>
          <li><span>Last sign-in</span><span class="text-end">{{ $linguist->last_login_at?->timezone($tz)->format('M j, Y g:i A') ?? 'Never' }}</span></li>
        </ul>
      </section>

      <section class="ad-card ad-card-flush h-auto mt-3" aria-labelledby="lgRecent">
        <div class="ad-card-head pad">
          <h2 id="lgRecent">Recent assignments</h2>
          <a href="{{ route('admin.assignments.index', ['q' => $linguist->email, 'status' => 'all']) }}" class="btn btn-ghost-ad btn-sm">All</a>
        </div>
        @if ($recent->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-briefcase"></i><p>No assignments yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Due</th><th scope="col" class="text-end">Pay</th><th scope="col">Status</th></tr></thead>
            <tbody>
              @foreach ($recent as $a)
              <tr>
                <td class="cell-main"><a href="{{ route('admin.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}</a></td>
                <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
                <td class="cell-inline"><span class="muted">{{ $a->due_at->timezone($tz)->format('M j') }}</span></td>
                <td class="num">{{ $money($a->payout_cents) }}</td>
                <td class="cell-inline"><span class="status {{ $a->status->badge() }}">{{ $a->status->label() }}</span></td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @endif
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="lgLoad">
        <div class="ad-card-head p-0 mb-3"><h2 id="lgLoad">This week</h2></div>
        @include('linguist.partials.capacity', ['load' => $load])
      </section>

      <section class="ad-card h-auto mt-3" aria-labelledby="lgEarn">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="lgEarn">Earnings</h2>
          @can('create', App\Models\LinguistPayout::class)
            @if ($earnings['pending_cents'] > 0)<a href="{{ route('admin.linguist-payouts.create', ['linguist' => $linguist->id]) }}" class="btn btn-ghost-ad btn-sm">New payout</a>@endif
          @endcan
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>This month</span><span class="text-end">{{ $money($earnings['month_cents']) }} <small class="muted">({{ $earnings['month_jobs'] }} {{ \Illuminate\Support\Str::plural('job', $earnings['month_jobs']) }})</small></span></li>
          <li><span>Not paid yet</span><span class="text-end">{{ $money($earnings['pending_cents']) }}</span></li>
          <li><span>Paid</span><span class="text-end">{{ $money($earnings['paid_cents']) }}</span></li>
        </ul>
      </section>

      @can('update', $linguist)
        @if ($linguist->isApproved())
        <section class="ad-card h-auto mt-3" aria-labelledby="lgSuspend">
          <div class="ad-card-head p-0 mb-1"><h2 id="lgSuspend">Suspend</h2></div>
          <p class="ad-card-sub mb-3">Signs the linguist out and blocks sign-in. Open assignments stay as they are.</p>
          <form method="POST" action="{{ route('admin.linguists.suspend', $linguist) }}" class="ad-form" novalidate data-confirm="Suspend {{ $linguist->fullName() }}?">
            @csrf
            <div class="row g-3">@include('admin.settings.partials.field', ['name' => 'reason', 'label' => 'Reason', 'col' => 'col-12', 'attrs' => ['maxlength' => 255, 'required' => 'required']])</div>
            <div class="ad-form-actions"><button type="submit" class="btn btn-danger-ad"><i class="fa-solid fa-user-lock"></i>Suspend</button></div>
          </form>
        </section>
        @endif
      @endcan
    </div>
  </div>
@endsection
