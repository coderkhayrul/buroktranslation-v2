<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Dashboard\BulkAssignOrdersRequest;
use App\Http\Requests\Admin\Dashboard\DashboardExportRequest;
use App\Http\Requests\Admin\Dashboard\DashboardOrdersRequest;
use App\Http\Requests\Admin\Dashboard\DashboardRangeRequest;
use App\Http\Resources\Admin\DashboardOrderResource;
use App\Models\Assignment;
use App\Models\Order;
use App\Services\Analytics\CsvExporter;
use App\Services\Analytics\DashboardAnalyticsService;
use App\Services\Orders\BulkAssignmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $analytics) {}

    public function index(DashboardRangeRequest $request): View
    {
        $admin = $request->user('admin');
        $range = $request->range();

        return view('admin.dashboard', [
            'admin' => $admin,
            'range' => $range,
            'initial' => $this->analytics->range($range),
            'pipeline' => $this->analytics->pipeline(),
            'risk' => $this->analytics->deadlinesAtRisk(),
            'workload' => $this->analytics->linguistWorkload(),
            'activity' => $this->analytics->recentActivity(),
            'reviews' => $this->analytics->latestReviews(),
            'system' => $this->analytics->systemStatus(),
            'canViewOrders' => $admin->can('viewAny', Order::class),
            'linguists' => $admin->can('create', Assignment::class) ? $this->analytics->assignableLinguists() : collect(),
        ]);
    }

    /** KPI cards, chart, mix and pairs for one date range. */
    public function data(DashboardRangeRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->analytics->range($request->range())]);
    }

    /** One page of the recent orders table, with the tab counts. */
    public function orders(DashboardOrdersRequest $request): JsonResponse
    {
        $orders = $this->analytics->orders($request->filter(), $request->search());

        return DashboardOrderResource::collection($orders)
            ->additional(['counts' => $this->analytics->orderCounts($request->search())])
            ->response();
    }

    public function export(DashboardExportRequest $request): StreamedResponse
    {
        $range = $request->range();
        $rows = $this->analytics->exportOrders($range)->map(function (Order $order) use ($request): array {
            $row = (new DashboardOrderResource($order))->toArray($request);

            return [$row['number'], $row['customer_name'], $row['customer_email'], $row['source'], $row['target'], $row['service'], number_format($row['amount'], 2, '.', ''), $row['status']['label'], $row['due']];
        });

        return CsvExporter::download(
            'burok-orders-'.$range->value.'-'.now()->format('Y-m-d').'.csv',
            ['Order', 'Customer', 'Email', 'From', 'To', 'Service', 'Amount', 'Status', 'Due'],
            $rows,
        );
    }

    public function bulkAssign(BulkAssignOrdersRequest $request, BulkAssignmentService $bulk): JsonResponse
    {
        $linguist = $request->linguist();
        $result = $bulk->assign($request->orderNumbers(), $linguist, $request->user('admin'));
        $count = count($result['assigned']);

        return response()->json([
            'message' => $count > 0
                ? $count.' '.($count === 1 ? 'order' : 'orders').' offered to '.$linguist->fullName().'.'
                : 'No orders were assigned.',
            'assigned' => $result['assigned'],
            'failed' => $result['failed'],
        ], $count > 0 ? 200 : 422);
    }
}
