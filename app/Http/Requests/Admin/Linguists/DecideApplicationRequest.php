<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Linguists;

use Illuminate\Foundation\Http\FormRequest;

/** Approve (note optional) or reject (note required; optionally email the applicant). */
class DecideApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can('decide', $this->route('application'));
    }

    public function rules(): array
    {
        $rejecting = $this->routeIs('admin.linguist-applications.reject');

        return [
            'note' => [$rejecting ? 'required' : 'nullable', 'string', 'max:1000'],
            'notify' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['note.required' => 'Write why the application is rejected. This note is for the team only.'];
    }
}
