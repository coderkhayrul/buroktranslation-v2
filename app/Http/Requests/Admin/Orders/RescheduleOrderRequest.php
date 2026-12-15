<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Orders;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class RescheduleOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('order'));
    }

    public function rules(): array
    {
        return ['due_at' => ['required', 'date', 'after:now']];
    }

    public function messages(): array
    {
        return ['due_at.after' => 'The due date must be in the future.'];
    }

    /** Entered in the display time zone, stored in UTC. */
    public function dueAt(): Carbon
    {
        return Carbon::parse($this->validated('due_at'), (string) config('app.display_timezone', 'UTC'))->utc();
    }
}
