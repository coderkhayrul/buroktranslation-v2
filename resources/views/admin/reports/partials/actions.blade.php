<a href="{{ route('admin.reports.export', ['report' => $report['type'], 'format' => 'csv', ...$range]) }}" class="btn btn-ghost-ad"><i class="fa-solid fa-file-csv"></i><span>CSV</span></a>
<a href="{{ route('admin.reports.export', ['report' => $report['type'], 'format' => 'pdf', ...$range]) }}" class="btn btn-ghost-ad"><i class="fa-solid fa-file-pdf"></i><span>PDF</span></a>
