<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Support;

use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReplyTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('reply', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
        ];
    }

    public function attributes(): array
    {
        return ['body' => 'reply'];
    }

    public function nextStatus(): ?TicketStatus
    {
        return filled($this->validated('status')) ? TicketStatus::from((string) $this->validated('status')) : null;
    }
}
