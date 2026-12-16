<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Support;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Status, priority and assignee. */
class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('update', $this->route('ticket'));
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(TicketStatus::class)],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'assigned_admin_id' => ['nullable', 'integer', Rule::exists('admins', 'id')->where('is_active', true)],
        ];
    }

    /** @return array{status: string, priority: string, assigned_admin_id: ?int} */
    public function ticketData(): array
    {
        return [
            'status' => (string) $this->validated('status'),
            'priority' => (string) $this->validated('priority'),
            'assigned_admin_id' => filled($this->validated('assigned_admin_id')) ? (int) $this->validated('assigned_admin_id') : null,
        ];
    }
}
