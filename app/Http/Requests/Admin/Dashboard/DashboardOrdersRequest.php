<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Dashboard;

use App\Models\Order;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Filter tab, search and page for the dashboard's recent orders table. */
class DashboardOrdersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('viewAny', Order::class);
    }

    public function rules(): array
    {
        return [
            'filter' => ['nullable', 'string', Rule::in(DashboardAnalyticsService::ORDER_FILTERS)],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filter(): string
    {
        return (string) ($this->validated('filter') ?? 'all');
    }

    public function search(): ?string
    {
        $q = trim((string) $this->validated('q'));

        return $q === '' ? null : $q;
    }
}
