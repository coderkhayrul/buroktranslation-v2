<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Profile;

use Illuminate\Foundation\Http\FormRequest;

/** Account settings → Security: sign out every other browser (confirmed with the current password). */
class LogoutOtherSessionsRequest extends FormRequest
{
    protected $errorBag = 'sessions';

    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['current_password' => ['required', 'string', 'current_password:admin']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['current_password.current_password' => 'Your current password is not correct.'];
    }
}
