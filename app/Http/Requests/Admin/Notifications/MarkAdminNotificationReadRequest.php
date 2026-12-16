<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Notifications;

use Illuminate\Foundation\Http\FormRequest;

/** Mark one or all of the signed-in admin's own notifications read (the service scopes to the admin). */
class MarkAdminNotificationReadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
