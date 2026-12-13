<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Enums\AdminPermission;
use Illuminate\Foundation\Http\FormRequest;

class SendTestSmsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::SettingsManage->value);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['test_phone' => preg_replace('/[\s().\-]/', '', (string) $this->input('test_phone'))]);
    }

    public function rules(): array
    {
        return ['test_phone' => ['required', 'regex:/^\+[1-9]\d{6,14}$/']];
    }

    public function messages(): array
    {
        return ['test_phone.regex' => 'Use international format with the country code, like +18005550199.'];
    }
}
