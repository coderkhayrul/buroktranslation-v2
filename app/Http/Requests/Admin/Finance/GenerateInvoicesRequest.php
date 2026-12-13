<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

class GenerateInvoicesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('generate', Invoice::class);
    }

    public function rules(): array
    {
        // Only months that have ended: a running month would miss its last orders.
        return ['month' => ['required', 'date_format:Y-m', 'before:'.now()->startOfMonth()->toDateString()]];
    }

    public function messages(): array
    {
        return ['month.before' => 'Choose a month that has already ended.'];
    }
}
