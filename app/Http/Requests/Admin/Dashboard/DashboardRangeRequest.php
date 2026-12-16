<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Dashboard;

use App\Enums\AdminPermission;
use App\Enums\DashboardRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ?range=today|7d|30d|12m for the dashboard widgets (defaults to 30 days). */
class DashboardRangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::DashboardView->value);
    }

    public function rules(): array
    {
        return ['range' => ['nullable', 'string', Rule::enum(DashboardRange::class)]];
    }

    public function range(): DashboardRange
    {
        return DashboardRange::tryFrom((string) $this->validated('range')) ?? DashboardRange::Month;
    }
}
