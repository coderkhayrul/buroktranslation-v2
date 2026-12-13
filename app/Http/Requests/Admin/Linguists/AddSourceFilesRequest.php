<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

class AddSourceFilesRequest extends FormRequest
{
    use SourceFileRules;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('assignment'));
    }

    public function rules(): array
    {
        return $this->sourceFileRules('source_files', true);
    }

    public function messages(): array
    {
        return ['source_files.required' => 'Choose at least one file.', ...$this->sourceFileMessages('source_files')];
    }
}
