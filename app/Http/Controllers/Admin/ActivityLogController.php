<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ActivityLogIndexRequest;
use App\Services\ActivityLog\ActivityLogQueryService;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __construct(private readonly ActivityLogQueryService $logs)
    {
    }

    public function index(ActivityLogIndexRequest $request): View
    {
        $filters = $request->filters();

        return view('admin.activity-logs.index', [
            'logs' => $this->logs->paginate($filters),
            'counts' => $this->logs->countsByCategory($filters),
            'filters' => $filters,
            'categories' => ActivityCategory::cases(),
        ]);
    }
}
