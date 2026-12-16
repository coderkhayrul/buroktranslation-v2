<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Support;

use App\Enums\TicketPriority;
use App\Models\SupportTicket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Open a ticket on a customer's behalf; the first message is emailed to them. */
class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', SupportTicket::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'order_number' => filled($this->input('order_number')) ? strtoupper(trim((string) $this->input('order_number'))) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:10000'],
            'priority' => ['required', Rule::enum(TicketPriority::class)],
            'order_number' => ['nullable', 'string', 'regex:/^BT-\d{6}$/', Rule::exists('orders', 'number')],
        ];
    }

    public function messages(): array
    {
        return ['order_number.regex' => 'Order numbers look like BT-123456.', 'order_number.exists' => 'No order has this number.'];
    }

    /** @return array{name: string, email: string, subject: string, message: string, priority: string, order_number: ?string} */
    public function ticketData(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'email' => (string) $this->validated('email'),
            'subject' => trim((string) $this->validated('subject')),
            'message' => trim((string) $this->validated('message')),
            'priority' => (string) $this->validated('priority'),
            'order_number' => $this->validated('order_number'),
        ];
    }
}
