@php
    use App\Services\Analytics\ReportService;
    $type = $report['type'];
    $tz = config('app.display_timezone', 'UTC');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>{{ $type->label() }} report</title>
  <style>
    @page { margin: 28px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1d2b24; }
    h1 { font-size: 18px; margin: 0 0 2px; color: #1C995E; }
    .sub { color: #5b6b63; margin: 0 0 14px; }
    .cards { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 16px; }
    .cards td { border: 1px solid #dfe7e2; border-radius: 6px; padding: 8px 10px; width: 25%; }
    .cards small { display: block; color: #5b6b63; font-size: 9px; }
    .cards strong { font-size: 14px; }
    table.data { width: 100%; border-collapse: collapse; }
    table.data th, table.data td { padding: 5px 6px; border-bottom: 1px solid #e6ece8; text-align: left; }
    table.data thead th { background: #f2f7f4; font-size: 9px; text-transform: uppercase; color: #5b6b63; }
    table.data .num { text-align: right; }
    table.data tfoot th { border-top: 2px solid #1d2b24; border-bottom: 0; }
    .foot { margin-top: 14px; color: #8a9790; font-size: 8px; }
  </style>
</head>
<body>
  <h1>{{ $type->label() }}</h1>
  <p class="sub">{{ $report['from']->format('M j, Y') }} to {{ $report['to']->format('M j, Y') }} · times in {{ $tz }}</p>

  <table class="cards"><tr>
    @foreach ($report['cards'] as $card)
    <td><small>{{ $card['label'] }}</small><strong>{{ ReportService::display($card['value'], $card['type']) }}</strong></td>
    @endforeach
  </tr></table>

  <table class="data">
    <thead><tr>@foreach ($report['columns'] as $col)<th @class(['num' => $col['type'] !== 'text'])>{{ $col['label'] }}</th>@endforeach</tr></thead>
    <tbody>
      @forelse ($report['rows'] as $row)
      <tr>@foreach ($report['columns'] as $col)<td @class(['num' => $col['type'] !== 'text'])>{{ $col['type'] === 'text' ? $row[$col['key']] : ReportService::display($row[$col['key']], $col['type']) }}</td>@endforeach</tr>
      @empty
      <tr><td colspan="{{ count($report['columns']) }}">No activity in this period.</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr>@foreach ($report['columns'] as $col)<th @class(['num' => $col['type'] !== 'text'])>{{ $col['type'] === 'text' ? ($report['totals'][$col['key']] ?? '') : ReportService::display($report['totals'][$col['key']] ?? null, $col['type']) }}</th>@endforeach</tr></tfoot>
  </table>

  <p class="foot">Generated {{ now($tz)->format('M j, Y H:i') }}</p>
</body>
</html>
