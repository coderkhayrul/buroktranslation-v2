<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Catalog;

use App\Enums\DocumentCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Search and filters for the Languages and Document types lists. */
class CatalogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware and the controller's Gate check cover access
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'popular', 'featured'])],
            'category' => ['nullable', Rule::enum(DocumentCategory::class)],
        ];
    }

    /** @return array{q: ?string, status: ?string, category: ?string} */
    public function filters(): array
    {
        $q = $this->validated('q');

        return [
            'q' => filled($q) ? trim((string) $q) : null,
            'status' => $this->validated('status'),
            'category' => $this->validated('category'),
        ];
    }
}
