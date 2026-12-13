<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

/** A note, a revision request or a cancellation reason on an assignment. */
class AssignmentNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('manage', $this->route('assignment'));
    }

    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:2000'],
            'from_customer' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['body.required' => $this->routeIs('admin.assignments.cancel') ? 'Say why the assignment is cancelled.' : 'Write the note.'];
    }
}
