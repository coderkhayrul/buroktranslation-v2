<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ReportType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Reports\ReportRequest;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Analytics\CsvExporter;
use App\Services\Analytics\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly ActivityLogService $activity,
    ) {}

    /** The first report this admin may open. */
    public function index(Request $request): RedirectResponse
    {
        $admin = $request->user('admin');
        $report = collect(ReportType::cases())->first(fn (ReportType $r): bool => $admin->can($r->permission()->value));
        abort_if($report === null, 403);

        return to_route('admin.reports.show', $report);
    }

    public function show(ReportRequest $request, ReportType $report): View
    {
        $admin = $request->user('admin');

        return view('admin.reports.show', [
            'report' => $this->reports->build($report, $request->fromDate(), $request->toDate()),
            'range' => $request->rangeQuery(),
            'tabs' => array_values(array_filter(ReportType::cases(), fn (ReportType $r): bool => $admin->can($r->permission()->value))),
        ]);
    }

    public function export(ReportRequest $request, ReportType $report, string $format): StreamedResponse|Response
    {
        $data = $this->reports->build($report, $request->fromDate(), $request->toDate());
        $filename = 'burok-'.$report->value.'-'.$data['from']->format('Ymd').'-'.$data['to']->format('Ymd');

        $this->activity->admin('report.exported', "Exported the {$report->label()} report ({$format})", null, [
            'report' => $report->value, 'format' => $format, ...$request->rangeQuery(),
        ], $request->user('admin'));

        if ($format === 'pdf') {
            return Pdf::loadView('admin.reports.pdf', ['report' => $data])->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        $columns = $data['columns'];
        $line = fn (array $row): array => array_map(fn (array $c) => ReportService::csvValue($row[$c['key']] ?? null, $c['type']), $columns);

        return CsvExporter::download(
            $filename.'.csv',
            array_column($columns, 'label'),
            [...array_map($line, $data['rows']), $line($data['totals'])],
        );
    }
}
