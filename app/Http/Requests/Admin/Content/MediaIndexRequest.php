<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Services\Content\MediaService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MediaIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(array_keys(MediaService::TYPES))],
        ];
    }

    /** @return array{q: ?string, type: ?string} */
    public function filters(): array
    {
        return [
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
            'type' => $this->validated('type'),
        ];
    }
}
