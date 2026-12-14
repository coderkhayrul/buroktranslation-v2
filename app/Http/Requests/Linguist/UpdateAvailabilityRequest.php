<?php

declare(strict_types=1);

namespace App\Http\Requests\Linguist;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('linguist') !== null;
    }

    public function rules(): array
    {
        return ['is_available' => ['required', 'boolean']];
    }
}
