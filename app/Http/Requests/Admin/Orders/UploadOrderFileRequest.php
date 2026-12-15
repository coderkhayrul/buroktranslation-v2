<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Enums\OrderFileKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The team's certificate or a corrected translation (PDF or Word), uploaded on the order page. */
class UploadOrderFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('order'));
    }

    public function rules(): array
    {
        $types = (array) config('linguists.delivery_types');

        return [
            'kind' => ['required', Rule::in([OrderFileKind::Translation->value, OrderFileKind::Certificate->value])],
            'file' => ['required', 'file', 'max:'.config('linguists.delivery_max_kb'), 'extensions:'.implode(',', array_keys($types)), 'mimetypes:'.implode(',', array_unique(array_merge(...array_values($types))))],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => 'Choose a file to upload.',
            'file.extensions' => 'Upload a PDF or Word file.',
            'file.mimetypes' => 'Upload a PDF or Word file.',
            'file.max' => 'The file can be up to '.(int) (config('linguists.delivery_max_kb') / 1024).' MB.',
        ];
    }

    public function kind(): OrderFileKind
    {
        return OrderFileKind::from($this->validated('kind'));
    }
}
