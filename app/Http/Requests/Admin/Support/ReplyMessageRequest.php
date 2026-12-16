<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Support;

use Illuminate\Foundation\Http\FormRequest;

class ReplyMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('reply', $this->route('message'));
    }

    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:10000']];
    }

    public function attributes(): array
    {
        return ['body' => 'reply'];
    }
}
