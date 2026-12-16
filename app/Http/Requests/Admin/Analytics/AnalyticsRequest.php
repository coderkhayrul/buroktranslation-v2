<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Analytics;

use App\Enums\AdminPermission;
use App\Enums\AnalyticsRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** ?range=today|7d|30d|90d|12m for the Analytics page (defaults to 30 days). */
class AnalyticsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::DashboardView->value);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['range' => ['nullable', 'string', Rule::enum(AnalyticsRange::class)]];
    }

    public function range(): AnalyticsRange
    {
        return AnalyticsRange::tryFrom((string) $this->validated('range')) ?? AnalyticsRange::Month;
    }
}
