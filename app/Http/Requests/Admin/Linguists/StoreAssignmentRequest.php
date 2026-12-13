<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use App\Models\Assignment;
use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StoreAssignmentRequest extends FormRequest
{
    use SourceFileRules;

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('create', Assignment::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['order' => mb_strtoupper(trim((string) $this->input('order')))]);
    }

    public function rules(): array
    {
        return [
            'order' => ['required', 'string', 'max:20', Rule::exists('orders', 'number')],
            'linguist_id' => ['required', 'integer', Rule::exists('linguists', 'id')],
            'source_language_id' => ['required', 'integer', Rule::exists('languages', 'id')],
            'target_language_id' => ['required', 'integer', 'different:source_language_id', Rule::exists('languages', 'id')],
            'units' => ['required', 'integer', 'between:1,1000000'],
            'rate' => ['nullable', 'numeric', 'decimal:0,4', 'gt:0', 'max:1000'],
            'due_at' => ['required', 'date', 'after:now'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            ...$this->sourceFileRules('source_files', false),
        ];
    }

    public function messages(): array
    {
        return [
            'order.exists' => 'There is no order with this number.',
            'target_language_id.different' => 'Choose two different languages.',
            'due_at.after' => 'The deadline must be in the future.',
            ...$this->sourceFileMessages('source_files'),
        ];
    }

    public function order(): Order
    {
        return Order::query()->where('number', $this->validated('order'))->firstOrFail();
    }

    /** @return array{source_language_id: int, target_language_id: int, units: int, rate: ?string, due_at: Carbon, instructions: ?string} */
    public function assignmentData(): array
    {
        return [
            'source_language_id' => (int) $this->validated('source_language_id'),
            'target_language_id' => (int) $this->validated('target_language_id'),
            'units' => (int) $this->validated('units'),
            'rate' => filled($this->validated('rate')) ? (string) $this->validated('rate') : null,
            // Entered in the display time zone, stored in UTC.
            'due_at' => Carbon::parse($this->validated('due_at'), (string) config('app.display_timezone', 'UTC'))->utc(),
            'instructions' => $this->validated('instructions'),
        ];
    }
}
