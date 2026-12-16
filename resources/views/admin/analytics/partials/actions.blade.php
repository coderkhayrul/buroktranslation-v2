<div class="seg" role="group" aria-label="Date range">
  @foreach (\App\Enums\AnalyticsRange::cases() as $option)
  @if ($range === $option)
  <a href="{{ route('admin.analytics.index', ['range' => $option->value]) }}" class="seg-btn active" aria-current="page">{{ $option->short() }}</a>
  @else
  <a href="{{ route('admin.analytics.index', ['range' => $option->value]) }}" class="seg-btn">{{ $option->short() }}</a>
  @endif
  @endforeach
</div>
<div class="dropdown">
  <button type="button" class="btn btn-ghost-ad" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa-solid fa-download"></i><span>Export CSV</span></button>
  <ul class="dropdown-menu dropdown-menu-end ad-menu">
    @foreach (['summary' => 'Summary (KPIs)', 'trend' => 'Revenue and orders over time', 'services' => 'Service breakdown', 'pairs' => 'Top language pairs'] as $dataset => $text)
    <li><a class="dropdown-item" href="{{ route('admin.analytics.export', ['range' => $range->value, 'dataset' => $dataset]) }}"><i class="fa-solid fa-file-csv"></i>{{ $text }}</a></li>
    @endforeach
  </ul>
</div>
