<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Analytics\AnalyticsExportRequest;
use App\Http\Requests\Admin\Analytics\AnalyticsRequest;
use App\Services\Analytics\AnalyticsService;
use App\Services\Analytics\CsvExporter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sidebar → Analytics: KPIs, trend, service split and language pairs for a date range, with CSV export. */
class AnalyticsController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(AnalyticsRequest $request): View
    {
        return view('admin.analytics.index', [
            ...$this->analytics->report($request->range()),
            'money' => $this->analytics->money(...),
        ]);
    }

    public function export(AnalyticsExportRequest $request): StreamedResponse
    {
        $range = $request->range();
        $dataset = $request->dataset();
        [$headers, $rows] = $this->analytics->export($range, $dataset);

        return CsvExporter::download('burok-analytics-'.$dataset.'-'.$range->value.'-'.now()->format('Y-m-d').'.csv', $headers, $rows);
    }
}
