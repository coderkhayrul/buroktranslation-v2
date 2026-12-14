@extends('layouts.linguist')

@section('title', 'Earnings & payouts')

@php
    $tz = config('app.display_timezone', 'UTC');
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $current = old('payout_method', $linguist->payout_method?->value ?? 'bank');
    $saved = $linguist->payout_details ?? [];
@endphp

@section('content')
  @include('linguist.partials.page-head', [
      'title' => 'Earnings & payouts',
      'sub' => 'Every approved job is added to your earnings. We pay them in batches to your payout method.',
      'crumbs' => ['Earnings & payouts' => null],
  ])

  <div class="row g-3 g-xl-4 mb-3">
    @foreach ([['fa-calendar', 'This month', $earnings['month_cents']], ['fa-hourglass-half', 'Pending', $earnings['pending_cents']], ['fa-circle-check', 'Paid', $earnings['paid_cents']]] as [$icon, $label, $cents])
    <div class="col-md-4">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid {{ $icon }}"></i></span><span class="kpi-label">{{ $label }}</span></div>
        <div class="kpi-value">{{ $money($cents) }}</div>
      </div>
    </div>
    @endforeach
  </div>

  <div class="row g-3 g-xl-4">
    <div class="col-xl-8">
      <section class="ad-card ad-card-flush h-auto" aria-labelledby="ppLedger">
        <div class="ad-card-head pad"><div><h2 id="ppLedger">Completed jobs</h2><p class="ad-card-sub">Approved deliveries and their payout status.</p></div></div>
        @if ($jobs->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-receipt"></i><p>No approved jobs yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Approved</th><th scope="col" class="text-end">Earned</th><th scope="col">Payout</th></tr></thead>
            <tbody>
              @foreach ($jobs as $a)
              <tr>
                <td class="cell-main"><a href="{{ route('linguist.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}<small>{{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }}</small></a></td>
                <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
                <td class="cell-inline"><span class="muted">{{ $a->completed_at?->timezone($tz)->format('M j, Y') }}</span></td>
                <td class="num">{{ $money($a->payout_cents) }}</td>
                <td class="cell-inline">
                  @if ($a->payoutState() === 'paid')
                    <span class="status s-done"><i class="fa-solid fa-circle-check"></i>Paid</span><small class="d-block muted">{{ $a->payout->reference }}</small>
                  @else
                    <span class="status s-new"><i class="fa-solid fa-hourglass-half"></i>Pending</span>@if ($a->payout)<small class="d-block muted">{{ $a->payout->reference }}</small>@endif
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="tbl-foot pad">
          <small>Showing {{ $jobs->firstItem() }}–{{ $jobs->lastItem() }} of {{ $jobs->total() }}</small>
          {{ $jobs->links('partials.admin.pagination') }}
        </div>
        @endif
      </section>

      <section class="ad-card ad-card-flush h-auto mt-3" aria-labelledby="ppPayouts">
        <div class="ad-card-head pad"><h2 id="ppPayouts">Payouts</h2></div>
        @if ($payouts->isEmpty())
          <div class="tbl-empty"><i class="fa-solid fa-money-bill-transfer"></i><p>No payouts yet.</p></div>
        @else
        <div class="table-responsive-ad">
          <table class="ad-table no-check">
            <thead><tr><th scope="col">Payout</th><th scope="col">Method</th><th scope="col" class="text-end">Amount</th><th scope="col">Status</th></tr></thead>
            <tbody>
              @foreach ($payouts as $p)
              <tr>
                <td class="cell-main"><span class="o-id">{{ $p->reference }}<small>{{ $p->created_at->timezone($tz)->format('M j, Y') }} · {{ $p->assignments_count }} {{ \Illuminate\Support\Str::plural('job', $p->assignments_count) }}</small></span>@if ($p->note)<small class="d-block muted">{{ $p->note }}</small>@endif</td>
                <td class="cell-inline"><span class="muted">{{ $p->method?->label() ?? '—' }}</span></td>
                <td class="num">{{ $money($p->amount_cents) }}</td>
                <td class="cell-inline"><span class="status {{ $p->status->badge() }}">{{ $p->status->label() }}</span>@if ($p->paid_at)<small class="d-block muted">{{ $p->paid_at->timezone($tz)->format('M j, Y') }} · {{ $p->paid_reference }}</small>@endif</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="tbl-foot pad">
          <small>Showing {{ $payouts->firstItem() }}–{{ $payouts->lastItem() }} of {{ $payouts->total() }}</small>
          {{ $payouts->links('partials.admin.pagination') }}
        </div>
        @endif
      </section>
    </div>

    <div class="col-xl-4">
      <section class="ad-card h-auto" id="method" aria-labelledby="ppMethod">
        <div class="ad-card-head p-0 mb-1"><h2 id="ppMethod">Payout method</h2></div>
        <p class="ad-card-sub mb-3">@if ($linguist->payout_method) Paid by {{ $linguist->payout_method->label() }}. @else Not set yet. @endif Your details are stored encrypted.</p>
        <form method="POST" action="{{ route('linguist.payouts.method') }}" class="ad-form" novalidate autocomplete="off">
          @csrf
          @method('PUT')
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="f_payout_method">Method</label>
              <select class="form-select @error('payout_method') is-invalid @enderror" id="f_payout_method" name="payout_method">
                @foreach ($methods as $m)<option value="{{ $m->value }}" @selected($current === $m->value)>{{ $m->label() }}</option>@endforeach
              </select>
            </div>
            @foreach ($methods as $m)
              <div class="col-12" data-show-when="payout_method={{ $m->value }}">
                <div class="row g-3">
                  @foreach ($m->fields() as $key => [$label, $max, $type])
                    @php $name = "details.$key"; @endphp
                    <div class="col-12">
                      <label class="form-label" for="pm_{{ $m->value }}_{{ $key }}">{{ $label }}</label>
                      <input type="{{ $type }}" class="form-control @if ($current === $m->value) @error($name) is-invalid @enderror @endif" id="pm_{{ $m->value }}_{{ $key }}" name="details[{{ $key }}]" maxlength="{{ $max }}" value="{{ $current === $m->value ? old("details.$key", $linguist->payout_method === $m ? ($saved[$key] ?? '') : '') : ($linguist->payout_method === $m ? ($saved[$key] ?? '') : '') }}" @disabled($current !== $m->value)>
                      @if ($current === $m->value) @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @endif
                    </div>
                  @endforeach
                </div>
              </div>
            @endforeach
            <div class="col-12">
              <label class="form-label" for="f_current_password">Your password</label>
              <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="f_current_password" name="current_password" autocomplete="current-password" required>
              @error('current_password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
              <div class="form-text">Needed to change where we send your money.</div>
            </div>
          </div>
          <div class="ad-form-actions"><button type="submit" class="btn btn-brand"><i class="fa-solid fa-check"></i>Save payout method</button></div>
        </form>
      </section>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  $(function () {
    // Only the chosen method's fields are sent.
    $('#f_payout_method').on('change', function () {
      var v = this.value;
      $('[data-show-when^="payout_method="]').each(function () {
        $(this).find('input').prop('disabled', $(this).data('show-when') !== 'payout_method=' + v);
      });
    });
  });
</script>
@endpush
