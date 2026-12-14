@extends('layouts.linguist')

@section('title', 'Assignments')

@php
    $money = fn (int $c): string => \App\Services\Pricing\Money::display($c);
    $tabs = [
        'active' => ['In progress', ($counts['accepted'] ?? 0) + ($counts['in_progress'] ?? 0) + ($counts['revision_requested'] ?? 0)],
        'offered' => ['Offers', $counts['offered'] ?? 0],
        'delivered' => ['Delivered', $counts['delivered'] ?? 0],
        'completed' => ['Completed', $counts['completed'] ?? 0],
        'closed' => ['Declined & cancelled', ($counts['declined'] ?? 0) + ($counts['cancelled'] ?? 0)],
    ];
@endphp

@section('content')
  @include('linguist.partials.page-head', [
      'title' => 'Assignments',
      'sub' => 'Accept offers, download source files and deliver your translations.',
      'crumbs' => ['Assignments' => null],
  ])

  <section class="ad-card ad-card-flush" aria-labelledby="laTitle">
    <div class="ad-card-head pad">
      <div><h2 id="laTitle">{{ $tabs[$tab][0] }}</h2><p class="ad-card-sub">{{ number_format($assignments->total()) }} shown</p></div>
    </div>

    <nav class="tabs-line pad" aria-label="Filter assignments">
      @foreach ($tabs as $key => [$label, $count])
        <a href="{{ route('linguist.assignments.index', ['tab' => $key]) }}" class="tab-line @if ($tab === $key) active @endif" @if ($tab === $key) aria-current="page" @endif>{{ $label }} <span>{{ $count }}</span></a>
      @endforeach
    </nav>

    @if ($assignments->isEmpty())
      <div class="tbl-empty"><i class="fa-solid fa-briefcase"></i><p>Nothing here.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead><tr><th scope="col">Order</th><th scope="col">Pair</th><th scope="col">Deadline</th><th scope="col" class="text-end">Pay</th><th scope="col">Status</th><th scope="col" class="col-act"><span class="visually-hidden">Open</span></th></tr></thead>
        <tbody>
          @foreach ($assignments as $a)
          <tr>
            <td class="cell-main"><a href="{{ route('linguist.assignments.show', $a) }}" class="o-id">{{ $a->order->number }}<small>{{ $a->order->service_type->label() }} · {{ number_format($a->units) }} {{ \Illuminate\Support\Str::plural($a->unit, $a->units) }}</small></a></td>
            <td class="cell-inline"><span class="muted">{{ $a->pairLabel() }}</span></td>
            <td class="cell-inline">@include('linguist.partials.due', ['assignment' => $a])</td>
            <td class="num">{{ $money($a->payout_cents) }}</td>
            <td class="cell-inline"><span class="status {{ $a->status->badge() }}"><i class="fa-solid {{ $a->status->icon() }}"></i>{{ $a->status->label() }}</span></td>
            <td class="col-act"><a href="{{ route('linguist.assignments.show', $a) }}" class="row-menu" aria-label="Open {{ $a->order->number }}"><i class="fa-solid fa-chevron-right"></i></a></td>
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
