<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\AccountType;
use App\Models\BusinessAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'first_name' => trim((string) $this->input('first_name')),
            'last_name' => trim((string) $this->input('last_name')),
        ]);

        // Business sign-up is switched off (config/features.php): every new account is personal.
        if (! BusinessAccount::enabled()) {
            $this->merge(['account_type' => AccountType::Personal->value, 'company' => null]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'account_type' => ['required', new Enum(AccountType::class)],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company' => ['nullable', 'string', 'max:150', Rule::requiredIf(fn (): bool => $this->input('account_type') === AccountType::Business->value)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-.\s]{6,30}$/'],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
            'newsletter' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'company.required' => __('Enter your company name.'),
            'terms.accepted' => __('Please accept the terms to create your account.'),
            'phone.regex' => __('Enter a valid phone number.'),
        ];
    }
}
