<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Enums\CmsPageType;
use App\Enums\ContentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Search and filters for the Pages, Blog and FAQ lists. */
class ContentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::enum(CmsPageType::class)],
            'status' => ['nullable', Rule::in([...array_column(ContentStatus::cases(), 'value'), 'homepage', 'hidden'])],
            'category' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /** @return array{q: ?string, type: string, status: ?string, category: ?int} */
    public function filters(): array
    {
        return [
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
            'type' => (string) ($this->validated('type') ?? CmsPageType::Page->value),
            'status' => $this->validated('status'),
            'category' => filled($this->validated('category')) ? (int) $this->validated('category') : null,
        ];
    }
}
