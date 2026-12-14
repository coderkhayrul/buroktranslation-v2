@extends('layouts.admin')

@section('title', 'New payout')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $chosen = array_map('intval', old('assignments', $assignments->pluck('id')->all()));
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'New payout for '.$linguist->fullName(),
      'sub' => 'Choose the approved jobs to pay. You send the money outside the app.',
      'crumbs' => ['Linguists' => route('admin.linguists.index'), 'Payouts' => route('admin.linguist-payouts.index'), 'New' => null],
  ])

  @include('admin.partials.flash', ['keys' => ['assignments']])

  @if (! $linguist->payout_method)
    <div class="ad-flash warn mb-3"><i class="fa-solid fa-triangle-exclamation"></i><p>{{ $linguist->first_name }} hasn't added a payout method yet. You can still create the payout.</p></div>
  @endif

  <section class="ad-card ad-card-flush">
    @if ($assignments->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-circle-check"></i><p>{{ $linguist->first_name }} has no unpaid approved jobs.</p></div>
    @else
    <form method="POST" action="{{ route('admin.linguist-payouts.store') }}" novalidate data-busy>
      @csrf
      <input type="hidden" name="linguist_id" value="{{ $linguist->id }}">
      <div class="table-responsive-ad">
        <table class="ad-table">
          <thead><tr><th scope="col" class="col-check"><span class="visually-hidden">Include</span></th><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Approved</th><th scope="col" class="text-end">Pay</th></tr></thead>
          <tbody>
            @foreach ($assignments as $a)
            <tr>
              <td class="col-check"><input class="form-check-input" type="checkbox" name="assignments[]" value="{{ $a->id }}" id="as_{{ $a->id }}" @checked(in_array($a->id, $chosen, true)) aria-label="Include {{ $a->order->number }}"></td>
              <td class="cell-main"><label for="as_{{ $a->id }}" class="o-id">{{ $a->order->number }}<small>{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }}</small></label></td>
              <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
              <td class="cell-inline"><span class="muted">{{ $a->completed_at->timezone($tz)->format('M j, Y') }}</span></td>
              <td class="num">{{ $money($a->payout_cents) }}</td>
            </tr>
            @endforeach
          </tbody>
          <tfoot><tr><th colspan="4" class="text-end">Total of all jobs</th><th class="text-end">{{ $money((int) $assignments->sum('payout_cents')) }}</th></tr></tfoot>
        </table>
      </div>
      <div class="pad ad-form">
        <div class="row g-3">@include('admin.settings.partials.field', ['name' => 'note', 'label' => 'Note', 'optional' => true, 'col' => 'col-12', 'hint' => 'The linguist sees this on the payout.', 'attrs' => ['maxlength' => 500]])</div>
        <div class="ad-form-actions">
          <button type="submit" class="btn btn-brand"><i class="fa-solid fa-money-bill-transfer"></i>Create payout</button>
          <a href="{{ route('admin.linguist-payouts.index') }}" class="btn btn-ghost-ad">Cancel</a>
        </div>
      </div>
    </form>
    @endif
  </section>
@endsection
