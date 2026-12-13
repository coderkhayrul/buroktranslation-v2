<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Admin;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateAdminRequest extends StoreAdminRequest
{
    public function authorize(): bool
    {
        $target = $this->route('admin');

        return $target instanceof Admin && ($this->user('admin')?->can('update', $target) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Admin $target */
        $target = $this->route('admin');

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('admins', 'email')->ignore($target->getKey())],
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id'), $this->superAdminRoleRule()],
            'password' => ['nullable', 'string', 'max:255', 'confirmed', Password::min(12)->letters()->numbers()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{name: string, email: string, role_id: int, password: string|null, is_active: bool} */
    public function adminData(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'role_id' => (int) $this->validated('role_id'),
            'password' => $this->validated('password'),
            'is_active' => $this->boolean('is_active'),
        ];
    }
}
