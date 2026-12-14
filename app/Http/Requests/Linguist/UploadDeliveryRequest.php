<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use App\Enums\OrderFileKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** A translated file or a translator's certificate (PDF or Word). */
class UploadDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('linguist')?->can('work', $this->route('assignment'));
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
