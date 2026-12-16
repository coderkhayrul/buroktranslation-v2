<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** Account settings → Profile: the signed-in admin's own details, avatar and timezone. */
class UpdateAdminProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => filled($this->input('phone')) ? trim((string) $this->input('phone')) : null,
            'job_title' => filled($this->input('job_title')) ? trim((string) $this->input('job_title')) : null,
            'bio' => filled($this->input('bio')) ? trim((string) $this->input('bio')) : null,
            'timezone' => filled($this->input('timezone')) ? (string) $this->input('timezone') : null,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $admin = $this->user('admin');

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:255', Rule::unique('admins', 'email')->ignore($admin?->getKey())],
            // Changing the sign-in email needs the current password.
            'current_password' => [Rule::requiredIf(fn (): bool => $this->emailChanged()), 'nullable', 'string', 'current_password:admin'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()\-.]{6,30}$/'],
            'job_title' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:500'],
            'timezone' => ['nullable', 'string', 'timezone:all'],
            'avatar' => ['nullable', File::types(['png', 'jpg', 'jpeg', 'webp'])->max(1024), 'dimensions:min_width=64,min_height=64,max_width=2000,max_height=2000'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password to change your email.',
            'current_password.current_password' => 'Your current password is not correct.',
            'phone.regex' => 'Enter a phone number with digits, spaces, dashes or a leading +.',
            'timezone.timezone' => 'Choose a timezone from the list.',
            'avatar.dimensions' => 'Use an image between 64 and 2000 pixels on each side.',
        ];
    }

    /** @return array{name: string, email: string, phone: ?string, job_title: ?string, bio: ?string, timezone: ?string} */
    public function profile(): array
    {
        return [
            'name' => (string) $this->validated('name'),
            'email' => (string) $this->validated('email'),
            'phone' => $this->validated('phone'),
            'job_title' => $this->validated('job_title'),
            'bio' => $this->validated('bio'),
            'timezone' => $this->validated('timezone'),
        ];
    }

    private function emailChanged(): bool
    {
        return mb_strtolower(trim((string) $this->input('email'))) !== mb_strtolower((string) $this->user('admin')?->email);
    }
}
