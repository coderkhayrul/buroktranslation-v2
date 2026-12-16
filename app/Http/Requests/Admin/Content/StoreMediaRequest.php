<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use App\Models\Media;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/** Upload up to 10 files. No SVG (it can carry script), nothing executable. */
class StoreMediaRequest extends FormRequest
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];

    public const MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

    public const MAX_KB = 5120;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', Media::class);
    }

    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'extensions:'.implode(',', self::EXTENSIONS), 'mimes:'.implode(',', self::EXTENSIONS), 'mimetypes:'.implode(',', self::MIME_TYPES), 'max:'.self::MAX_KB],
            'alt' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.extensions' => 'Upload JPG, PNG, WebP, GIF or PDF files.',
            'files.*.mimes' => 'Upload JPG, PNG, WebP, GIF or PDF files.',
            'files.*.mimetypes' => 'Upload JPG, PNG, WebP, GIF or PDF files.',
            'files.*.max' => 'Each file can be up to 5 MB.',
        ];
    }

    /** @return list<UploadedFile> */
    public function uploads(): array
    {
        return array_values($this->file('files', []));
    }

    public function alt(): ?string
    {
        return filled($this->validated('alt')) ? trim((string) $this->validated('alt')) : null;
    }
}
