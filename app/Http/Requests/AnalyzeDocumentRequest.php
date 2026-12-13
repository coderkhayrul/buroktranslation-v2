<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\DocumentFileKind;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * One file for page/word estimation. Open to guests (the order form) and signed-in users.
 * The type is checked three ways: the file name's extension, the content type the server
 * detects (finfo, not the browser's claim), and that the two agree.
 */
class AnalyzeDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $types = config('documents.types');

        return [
            'file' => [
                'required',
                'file',
                'max:'.(int) config('documents.max_upload_kb'),
                'extensions:'.implode(',', array_keys($types)),
                'mimetypes:'.implode(',', array_unique(array_merge(...array_values($types)))),
            ],
        ];
    }

    public function messages(): array
    {
        $maxMb = intdiv((int) config('documents.max_upload_kb'), 1024);

        return [
            'file.required' => 'Choose a file to upload.',
            'file.uploaded' => "The file couldn't be uploaded. Files can be up to {$maxMb} MB.",
            'file.max' => "Files can be up to {$maxMb} MB.",
            'file.extensions' => 'Upload a PDF, JPG, PNG or Word (.doc, .docx) file.',
            'file.mimetypes' => 'Upload a PDF, JPG, PNG or Word (.doc, .docx) file.',
        ];
    }

    /** The detected content type must be one listed for the file's own extension (e.g. no PNG renamed to .pdf). */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $file = $this->file('file');
                $extension = strtolower($file->getClientOriginalExtension());

                if (! in_array($file->getMimeType(), config("documents.types.$extension", []), true)) {
                    $validator->errors()->add('file', "The file's contents don't match its .{$extension} extension.");
                }
            },
        ];
    }

    public function kind(): DocumentFileKind
    {
        return DocumentFileKind::fromExtension($this->file('file')->getClientOriginalExtension());
    }
}
