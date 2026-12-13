<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

/** Source documents: the same types and size limit as customer uploads (config/documents.php). */
trait SourceFileRules
{
    /** @return array<string, mixed> */
    protected function sourceFileRules(string $field, bool $required): array
    {
        $types = (array) config('documents.types');

        return [
            $field => [$required ? 'required' : 'nullable', 'array', 'max:10'],
            $field.'.*' => ['file', 'max:'.config('documents.max_upload_kb'), 'extensions:'.implode(',', array_keys($types)), 'mimetypes:'.implode(',', array_unique(array_merge(...array_values($types))))],
        ];
    }

    /** @return array<string, string> */
    protected function sourceFileMessages(string $field): array
    {
        return [
            $field.'.*.extensions' => 'Upload PDF, JPG, PNG or Word files.',
            $field.'.*.mimetypes' => 'Upload PDF, JPG, PNG or Word files.',
            $field.'.*.max' => 'Each file can be up to '.(int) (config('documents.max_upload_kb') / 1024).' MB.',
            $field.'.max' => 'Upload up to 10 files at a time.',
        ];
    }
}
