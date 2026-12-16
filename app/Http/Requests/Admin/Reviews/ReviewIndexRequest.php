<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Reviews;

use App\Services\Reviews\ReviewService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(array_keys(ReviewService::TABS))],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ];
    }

    /** @return array{q: ?string, tab: string, rating: ?int} */
    public function filters(): array
    {
        return [
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
            'tab' => (string) ($this->validated('tab') ?? 'pending'),
            'rating' => filled($this->validated('rating')) ? (int) $this->validated('rating') : null,
        ];
    }
}
