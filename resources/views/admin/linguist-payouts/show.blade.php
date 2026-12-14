@extends('layouts.admin')

@section('title', 'Payout '.$payout->reference)

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $l = $payout->linguist;
    $details = $payout->method && $l->payout_method === $payout->method ? ($l->payout_details ?? []) : [];
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Payout '.$payout->reference,
      'sub' => $l->fullName().' · created by '.($payout->creator?->name ?? 'an admin').' on '.$payout->created_at->timezone($tz)->format('M j, Y'),
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Payouts' => route('admin.linguist-payouts.index'), $payout->reference => null],
  ])

  @include('admin.partials.flash', ['keys' => ['payout']])

  <div class="row g-3">
    <div class="col-lg-7">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="poJobs">
        <div class="ad-card-head pad"><h2 id="poJobs">Jobs</h2></div>
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Approved</th><th scope="col" class="text-end">Pay</th></tr></thead>
            <tbody>
              @foreach ($payout->assignments as $a)
              <tr>
                <td class="cell-main"><a href="{{ route('admin.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}<small>{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }}</small></a></td>
                <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
                <td class="cell-inline"><span class="muted">{{ $a->completed_at?->timezone($tz)->format('M j, Y') }}</span></td>
                <td class="num">{{ $money($a->payout_cents) }}</td>
              </tr>
              @endforeach
            </tbody>
            <tfoot><tr><th colspan="3" class="text-end">Total</th><th class="text-end">{{ $money($payout->amount_cents) }}</th></tr></tfoot>
          </table>
        </div>
      </section>
    </div>

    <div class="col-lg-5">
      <section class="ad-card h-auto" aria-labelledby="poSummary">
        <div class="ad-card-head p-0 mb-3">
          <h2 id="poSummary">Summary</h2>
          <span class="status {{ $payout->status->badge() }}">{{ $payout->status->label() }}</span>
        </div>
        <ul class="sys-list list-unstyled">
          <li><span>Amount</span><span class="text-end"><strong>{{ $money($payout->amount_cents) }}</strong> {{ $payout->currency }}</span></li>
          <li><span>Method</span><span class="text-end">{{ $payout->method?->label() ?? 'Not set' }}</span></li>
          @foreach (($payout->method?->fields() ?? []) as $key => [$label])
            <li><span>{{ $label }}</span><span class="text-end">{{ $details[$key] ?? '—' }}</span></li>
          @endforeach
          @if ($payout->note)<li><span>Note</span><span class="text-end">{{ $payout->note }}</span></li>@endif
          @if ($payout->paid_at)
            <li><span>Paid</span><span class="text-end">{{ $payout->paid_at->timezone($tz)->format('M j, Y g:i A') }}<small class="d-block muted">by {{ $payout->payer?->name ?? '—' }}</small></span></li>
            <li><span>Transfer reference</span><span class="text-end">{{ $payout->paid_reference }}</span></li>
          @endif
        </ul>
        @if ($payout->method && $l->payout_method !== $payout->method)
          <div class="ad-flash warn mt-3"><i class="fa-solid fa-triangle-exclamation"></i><p>{{ $l->first_name }} has since changed their payout method to {{ $l->payout_method?->label() ?? 'none' }}. Check with them before sending.</p></div>
        @endif
      </section>

      @can('settle', $payout)
      <section class="ad-card h-auto mt-3" aria-labelledby="poPay">
        <div class="ad-card-head p-0 mb-1"><h2 id="poPay">Mark as paid</h2></div>
        <p class="ad-card-sub mb-3">Do this after you've sent {{ $money($payout->amount_cents) }} to {{ $l->first_name }}.</p>
        <form method="POST" action="{{ route('admin.linguist-payouts.paid', $payout) }}" class="ad-form" novalidate data-confirm="Mark {{ $payout->reference }} as paid?">
          @csrf
          <div class="row g-3">@include('admin.settings.partials.field', ['name' => 'paid_reference', 'label' => 'Transfer reference', 'col' => 'col-12', 'attrs' => ['maxlength' => 100, 'required' => 'required']])</div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-circle-check"></i>Mark as paid</button></div>
        </form>
        <form method="POST" action="{{ route('admin.linguist-payouts.cancel', $payout) }}" class="mt-3" data-confirm="Cancel {{ $payout->reference }}? Its jobs go back to unpaid.">
          @csrf
          <button type="submit" class="btn btn-ghost-ad btn-sm"><i class="fa-solid fa-ban"></i>Cancel payout</button>
        </form>
      </section>
      @endcan
    </div>
  </div>
@endsection
