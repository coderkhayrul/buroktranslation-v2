<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Content;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMediaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('medium'));
    }

    public function rules(): array
    {
        return [
            'alt' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:150'],
        ];
    }

    /** @return array{alt: ?string, title: ?string} */
    public function mediaData(): array
    {
        $clean = fn (string $key): ?string => filled($this->validated($key)) ? trim((string) $this->validated($key)) : null;

        return ['alt' => $clean('alt'), 'title' => $clean('title')];
    }
}
