<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Enums\AdminPermission;
use Illuminate\Foundation\Http\FormRequest;

class SendTestEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::SettingsManage->value);
    }

    public function rules(): array
    {
        return ['test_email' => ['required', 'email:rfc', 'max:255']];
    }

    public function attributes(): array
    {
        return ['test_email' => 'email address'];
    }
}
