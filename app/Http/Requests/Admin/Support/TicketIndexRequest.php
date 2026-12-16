<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Support;

use App\Enums\TicketPriority;
use App\Services\Support\TicketService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // the controller checks the policy
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'tab' => ['nullable', Rule::in(array_keys(TicketService::TABS))],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
        ];
    }

    /** @return array{q: ?string, tab: string, priority: ?string} */
    public function filters(): array
    {
        return [
            'q' => filled($this->validated('q')) ? trim((string) $this->validated('q')) : null,
            'tab' => (string) ($this->validated('tab') ?? 'active'),
            'priority' => $this->validated('priority'),
        ];
    }
}
