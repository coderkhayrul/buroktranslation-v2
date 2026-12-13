<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Role::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', Rule::exists('permissions', 'id')],
        ];
    }

    /** @return array{name: string, description: string|null, permissions: list<int>} */
    public function roleData(): array
    {
        return [
            'name' => trim((string) $this->validated('name')),
            'description' => $this->validated('description'),
            'permissions' => array_map('intval', $this->validated('permissions') ?? []),
        ];
    }
}
