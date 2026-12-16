<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Analytics;

use App\Services\Analytics\AnalyticsService;
use Illuminate\Validation\Rule;

/** ?range=…&dataset=summary|trend|services|pairs for the CSV export (defaults to the trend). */
class AnalyticsExportRequest extends AnalyticsRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'dataset' => ['nullable', 'string', Rule::in(AnalyticsService::DATASETS)],
        ];
    }

    public function dataset(): string
    {
        return (string) ($this->validated('dataset') ?? 'trend');
    }
}
