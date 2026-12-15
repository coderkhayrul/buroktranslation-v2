<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use App\Enums\AssignmentStatus;
use App\Http\Requests\Admin\Linguists\StoreAssignmentRequest;
use App\Models\Order;

/** Assign (or reassign) from the order page: the order comes from the route. */
class AssignOrderRequest extends StoreAssignmentRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('order'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['order' => $this->route('order')->number]);
    }

    public function rules(): array
    {
        $hasActive = $this->route('order')->assignments()->whereIn('status', AssignmentStatus::activeValues())->exists();

        return [
            ...parent::rules(),
            'reassign_reason' => [$hasActive ? 'required' : 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'reassign_reason.required' => 'This order already has a linguist. Say why it is being reassigned.'];
    }

    public function order(): Order
    {
        return $this->route('order');
    }

    public function reassignReason(): ?string
    {
        return filled($this->validated('reassign_reason')) ? (string) $this->validated('reassign_reason') : null;
    }
}
