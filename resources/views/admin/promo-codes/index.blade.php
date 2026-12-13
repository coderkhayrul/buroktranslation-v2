@extends('layouts.admin')

@section('title', 'Promo codes')

@php
    $tabs = ['' => ['All', $counts['all']], 'active' => ['Active', $counts['active']], 'scheduled' => ['Scheduled', $counts['scheduled']], 'expired' => ['Expired or used up', $counts['expired']], 'inactive' => ['Switched off', $counts['inactive']]];
    $stateBadges = [
        'active' => ['s-done', 'fa-circle-check', 'Active'],
        'scheduled' => ['s-progress', 'fa-calendar', 'Scheduled'],
        'expired' => ['s-late', 'fa-hourglass-end', 'Expired'],
        'used_up' => ['s-review', 'fa-ban', 'Used up'],
        'inactive' => ['s-off', 'fa-eye-slash', 'Off'],
    ];
    $tz = config('app.display_timezone', 'UTC');
@endphp

@section('content')
  @include('admin.partials.page-head', [
      'title' => 'Promo codes',
      'sub' => 'Discounts customers enter at checkout. A use is counted when the order is paid.',
      'crumbs' => ['Finance' => null, 'Promo codes' => null],
      'actionsView' => 'admin.promo-codes.partials.actions-index',
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="promoTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="promoTitle">All promo codes</h2>
        <p class="ad-card-sub">Codes are not case-sensitive. Codes that have been used can be switched off but not deleted.</p>
      </div>
      <form method="GET" action="{{ route('admin.promo-codes.index') }}" class="filter-bar" role="search">
        @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
        <div class="tbl-search"><i class="fa-solid fa-magnifying-glass"></i><input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Code or description" aria-label="Search promo codes" maxlength="100"></div>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Search</button>
        @if ($filters['q'])<a href="{{ route('admin.promo-codes.index', array_filter(['status' => $filters['status']])) }}" class="btn btn-ghost-ad btn-sm">Clear</a>@endif
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Filter promo codes">
      @foreach ($tabs as $value => [$label, $count])
        @php $active = (string) $filters['status'] === $value; @endphp
        <a href="{{ route('admin.promo-codes.index', array_filter(['status' => $value, 'q' => $filters['q']])) }}" class="tab-line @if ($active) active @endif" @if ($active) aria-current="page" @endif>{{ $label }} <span>{{ $count }}</span></a>
      @endforeach
    </nav>

    @if ($promoCodes->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-ticket"></i><p>No promo codes match this view.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            <th scope="col">Code</th>
            <th scope="col">Discount</th>
            <th scope="col">Used</th>
            <th scope="col">Valid</th>
            <th scope="col">Status</th>
            <th scope="col" class="col-act"><span class="visually-hidden">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($promoCodes as $promo)
          @php [$badge, $icon, $stateLabel] = $stateBadges[$promo->state()]; @endphp
          <tr>
            <td class="cell-main wrap">
              <span class="o-id"><code class="log-event">{{ $promo->code }}</code>
                @if ($promo->description)<small>{{ $promo->description }}</small>@endif
              </span>
            </td>
            <td class="cell-inline">
              <strong>{{ $promo->discount_type === \App\Enums\DiscountType::Percent ? rtrim(rtrim((string) $promo->discount_value, '0'), '.').'%' : '$'.number_format((float) $promo->discount_value, 2) }}</strong>
              @if ($promo->min_subtotal || $promo->max_discount)
                <small class="d-block muted">@if ($promo->min_subtotal)Orders from ${{ number_format((float) $promo->min_subtotal, 2) }}@endif @if ($promo->max_discount) · up to ${{ number_format((float) $promo->max_discount, 2) }}@endif</small>
              @endif
            </td>
            <td class="cell-inline"><span class="muted">{{ number_format($promo->redemptions_count) }}{{ $promo->max_redemptions ? ' / '.number_format($promo->max_redemptions) : '' }}</span></td>
            <td class="cell-inline">
              <span class="muted">
                @if ($promo->starts_at || $promo->expires_at)
                  {{ $promo->starts_at?->timezone($tz)->format('M j, Y') ?? 'Now' }} – {{ $promo->expires_at?->timezone($tz)->format('M j, Y') ?? 'no end' }}
                @else
                  Always
                @endif
              </span>
            </td>
            <td class="cell-inline"><span class="status {{ $badge }}"><i class="fa-solid {{ $icon }}"></i>{{ $stateLabel }}</span></td>
            <td class="col-act">
              @include('admin.partials.row-actions', [
                  'item' => $promo,
                  'label' => $promo->code,
                  'editUrl' => route('admin.promo-codes.edit', $promo),
                  'deleteUrl' => route('admin.promo-codes.destroy', $promo),
                  'confirm' => "Delete the promo code {$promo->code}? This cannot be undone.",
              ])
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif

    <div class="tbl-foot pad">
      <small>Showing {{ $promoCodes->firstItem() ?? 0 }}–{{ $promoCodes->lastItem() ?? 0 }} of {{ $promoCodes->total() }}</small>
      {{ $promoCodes->links('partials.admin.pagination') }}
    </div>
  </section>
@endsection
