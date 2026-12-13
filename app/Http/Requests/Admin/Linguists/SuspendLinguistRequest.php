<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

class SuspendLinguistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('linguist'));
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:255']];
    }
}
