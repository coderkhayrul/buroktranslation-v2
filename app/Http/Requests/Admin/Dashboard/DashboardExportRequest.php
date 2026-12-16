<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Dashboard;

use App\Models\Order;

/** CSV export of the paid orders in the selected range: needs orders.view on top of the dashboard. */
class DashboardExportRequest extends DashboardRangeRequest
{
    public function authorize(): bool
    {
        return parent::authorize() && (bool) $this->user('admin')?->can('viewAny', Order::class);
    }
}
