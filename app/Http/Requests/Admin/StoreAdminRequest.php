<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Admin::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admins', 'email')],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id'), $this->superAdminRoleRule()],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(12)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{name: string, email: string, role_id: int, password: string, is_active: bool} */
    public function adminData(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'role_id' => (int) $this->validated('role_id'),
            'password' => (string) $this->validated('password'),
            'is_active' => $this->boolean('is_active'),
        ];
    }

    /** Only a Super Admin may hand out the Super Admin role. */
    protected function superAdminRoleRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $role = \App\Models\Role::query()->find($value);

            if ($role?->isSuperAdmin() && ! $this->user('admin')?->isSuperAdmin()) {
                $fail(__('Only a Super Admin can assign the Super Admin role.'));
            }
        };
    }
}
