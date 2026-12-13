<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\ActivityCategory;
use App\Enums\AdminPermission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class ActivityLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can(AdminPermission::ActivityLogsView->value) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'category' => ['nullable', new Enum(ActivityCategory::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array{category: ActivityCategory|null, q: string|null, from: string|null, to: string|null} */
    public function filters(): array
    {
        return [
            'category' => $this->filled('category') ? ActivityCategory::from((string) $this->validated('category')) : null,
            'q' => $this->validated('q'),
            'from' => $this->validated('from'),
            'to' => $this->validated('to'),
        ];
    }
}
