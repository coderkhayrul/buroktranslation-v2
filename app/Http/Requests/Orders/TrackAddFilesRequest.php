<?php

declare(strict_types=1);

namespace App\Http\Requests\Orders;

use Illuminate\Foundation\Http\FormRequest;

/** Extra documents added from the tracking page (the controller checks the session). */
class TrackAddFilesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $types = (array) config('documents.types');

        return [
            'files' => ['required', 'array', 'min:1', 'max:'.PlaceOrderRequest::MAX_FILES],
            'files.*' => ['required', 'file', 'max:'.config('documents.max_upload_kb'), 'extensions:'.implode(',', array_keys($types)), 'mimetypes:'.implode(',', array_unique(array_merge(...array_values($types))))],
        ];
    }

    public function messages(): array
    {
        $maxMb = intdiv((int) config('documents.max_upload_kb'), 1024);

        return [
            'files.required' => 'Choose a file to add.',
            'files.max' => 'Add up to '.PlaceOrderRequest::MAX_FILES.' files at a time.',
            'files.*.max' => "Files can be up to {$maxMb} MB.",
            'files.*.extensions' => 'Upload PDF, JPG, PNG or Word (.doc, .docx) files.',
            'files.*.mimetypes' => 'Upload PDF, JPG, PNG or Word (.doc, .docx) files.',
        ];
    }
}
