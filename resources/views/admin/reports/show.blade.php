@extends('layouts.admin')

@php
    use App\Services\Analytics\ReportService;
    $type = $report['type'];
    $tz = config('app.display_timezone', 'UTC');
    $presets = [
        'Last 7 days' => [now($tz)->subDays(6)->format('Y-m-d'), now($tz)->format('Y-m-d')],
        'Last 30 days' => [now($tz)->subDays(29)->format('Y-m-d'), now($tz)->format('Y-m-d')],
        'This month' => [now($tz)->startOfMonth()->format('Y-m-d'), now($tz)->format('Y-m-d')],
        'Last 12 months' => [now($tz)->subMonthsNoOverflow(11)->startOfMonth()->format('Y-m-d'), now($tz)->format('Y-m-d')],
    ];
@endphp

@section('title', $type->label().' report')

@section('content')
  @include('admin.partials.page-head', [
      'title' => $type->label(),
      'sub' => $type->description().' '.$report['from']->format('M j, Y').' to '.$report['to']->format('M j, Y').' ('.$tz.').',
      'crumbs' => ['Reports' => route('admin.reports.index'), $type->label() => null],
      'actionsView' => 'admin.reports.partials.actions',
  ])

  <div class="row g-3 g-xl-4 kpi-row">
    @foreach ($report['cards'] as $card)
    <div class="col-6 col-xl-3">
      <div class="kpi">
        <div class="kpi-top"><span class="kpi-icon"><i class="fa-solid {{ $card['icon'] }}"></i></span><span class="kpi-label">{{ $card['label'] }}</span></div>
        <div class="kpi-value">{{ ReportService::display($card['value'], $card['type']) }}</div>
      </div>
    </div>
    @endforeach
  </div>

  <section class="ad-card ad-card-flush" aria-labelledby="reportTitle">
    <div class="ad-card-head pad">
      <div>
        <h2 id="reportTitle">{{ $type === \App\Enums\ReportType::Payouts ? 'By linguist' : ($report['granularity'] === 'month' ? 'By month' : 'By day') }}</h2>
        <p class="ad-card-sub">{{ count($report['rows']) }} {{ Str::plural('row', count($report['rows'])) }}</p>
      </div>
      <form method="GET" action="{{ route('admin.reports.show', $type) }}" class="filter-bar" aria-label="Date range">
        <input type="date" name="from" value="{{ $range['from'] }}" max="{{ now($tz)->format('Y-m-d') }}" class="form-control form-control-ad @error('from') is-invalid @enderror" aria-label="From date" required>
        <input type="date" name="to" value="{{ $range['to'] }}" max="{{ now($tz)->format('Y-m-d') }}" class="form-control form-control-ad @error('to') is-invalid @enderror" aria-label="To date" required>
        <button type="submit" class="btn btn-ghost-ad btn-sm">Apply</button>
        <div class="dropdown">
          <button type="button" class="btn btn-ghost-ad btn-sm" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-regular fa-calendar"></i>Presets</button>
          <ul class="dropdown-menu dropdown-menu-end ad-menu">
            @foreach ($presets as $label => [$pFrom, $pTo])
            <li><a class="dropdown-item" href="{{ route('admin.reports.show', ['report' => $type, 'from' => $pFrom, 'to' => $pTo]) }}">{{ $label }}</a></li>
            @endforeach
          </ul>
        </div>
      </form>
    </div>

    <nav class="tabs-line pad" aria-label="Reports">
      @foreach ($tabs as $tab)
      <a href="{{ route('admin.reports.show', ['report' => $tab, ...$range]) }}" class="tab-line @if ($tab === $type) active @endif" @if ($tab === $type) aria-current="page" @endif><i class="fa-solid {{ $tab->icon() }} me-1"></i>{{ $tab->label() }}</a>
      @endforeach
    </nav>

    @if ($errors->any())
    <div class="pad"><div class="alert alert-danger mb-0 mt-3" role="alert">{{ $errors->first() }}</div></div>
    @endif

    @if ($report['rows'] === [])
      <div class="tbl-empty"><i class="fa-regular fa-folder-open"></i><p>No activity in this period.</p></div>
    @else
    <div class="table-responsive-ad">
      <table class="ad-table no-check">
        <thead>
          <tr>
            @foreach ($report['columns'] as $col)
            <th scope="col" @class(['text-end' => $col['type'] !== 'text'])>{{ $col['label'] }}</th>
            @endforeach
          </tr>
        </thead>
        <tbody>
          @foreach ($report['rows'] as $row)
          <tr>
            @foreach ($report['columns'] as $col)
              @if ($col['type'] === 'text')
              <td class="{{ $loop->first ? 'cell-main' : 'cell-inline' }}" data-label="{{ $col['label'] }}">{{ $row[$col['key']] }}</td>
              @else
              <td class="num" data-label="{{ $col['label'] }}">{{ ReportService::display($row[$col['key']], $col['type']) }}</td>
              @endif
            @endforeach
          </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr>
            @foreach ($report['columns'] as $col)
              @if ($col['type'] === 'text')
              <th scope="row" class="cell-main">{{ $report['totals'][$col['key']] ?? '' }}</th>
              @else
              <th class="num text-end">{{ ReportService::display($report['totals'][$col['key']] ?? null, $col['type']) }}</th>
              @endif
            @endforeach
          </tr>
        </tfoot>
      </table>
    </div>
    @endif
  </section>
@endsection
