<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/** Customer reset: same rules as registration. */
class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
        ];
    }

    /** @return array{token: string, email: string, password: string, password_confirmation: string} */
    public function resetData(): array
    {
        return [
            'token' => (string) $this->validated('token'),
            'email' => mb_strtolower(trim((string) $this->validated('email'))),
            'password' => (string) $this->validated('password'),
            'password_confirmation' => (string) $this->input('password_confirmation'),
        ];
    }
}
