<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Reports;

use App\Enums\ReportType;
use App\Services\Analytics\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Date range for a report (display time zone). Defaults to the last 30 days. */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $report = $this->route('report');

        return $report instanceof ReportType && (bool) $this->user('admin')?->can($report->permission()->value);
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public function messages(): array
    {
        return ['to.after_or_equal' => 'The end date must be on or after the start date.'];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->fromDate()->diffInDays($this->toDate()) >= ReportService::MAX_DAYS) {
                $validator->errors()->add('to', 'A report can cover at most '.ReportService::MAX_DAYS.' days.');
            }
        }];
    }

    /** A bad range sends the admin back to the report's default range, never to the same bad URL. */
    protected function getRedirectUrl(): string
    {
        $report = $this->route('report');

        return $report instanceof ReportType ? route('admin.reports.show', $report) : route('admin.reports.index');
    }

    public function report(): ReportType
    {
        return $this->route('report');
    }

    public function fromDate(): CarbonImmutable
    {
        $from = $this->input('from');

        return is_string($from) && $from !== ''
            ? CarbonImmutable::createFromFormat('!Y-m-d', $from, $this->tz())
            : $this->toDate()->subDays(29)->startOfDay();
    }

    public function toDate(): CarbonImmutable
    {
        $to = $this->input('to');

        return is_string($to) && $to !== ''
            ? CarbonImmutable::createFromFormat('!Y-m-d', $to, $this->tz())
            : CarbonImmutable::now($this->tz())->startOfDay();
    }

    /** @return array{from: string, to: string} for links and forms */
    public function rangeQuery(): array
    {
        return ['from' => $this->fromDate()->format('Y-m-d'), 'to' => $this->toDate()->format('Y-m-d')];
    }

    private function tz(): string
    {
        return (string) config('app.display_timezone', 'UTC');
    }
}
