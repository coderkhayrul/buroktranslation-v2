<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Enums\AdminPermission;
use App\Models\EmailTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEmailTemplateRequest extends FormRequest
{
    private const FIELDS = ['subject', 'greeting', 'body', 'action_text', 'outro'];

    public function authorize(): bool
    {
        return (bool) $this->user('admin')?->can(AdminPermission::SettingsManage->value);
    }

    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:200'],
            'greeting' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'action_text' => ['nullable', 'string', 'max:60'],
            'outro' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /** Only the placeholders listed for this template may be used. */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var EmailTemplate $template */
                $template = $this->route('email_template');
                $allowed = [...$template->placeholders, 'site_name', 'support_phone', 'support_email'];

                foreach (self::FIELDS as $field) {
                    preg_match_all('/\{([a-z0-9_]+)\}/i', (string) $this->input($field), $matches);
                    $unknown = array_diff($matches[1], $allowed);

                    if ($unknown !== []) {
                        $validator->errors()->add($field, 'Unknown placeholder: {'.implode('}, {', $unknown).'}');
                    }
                }
            },
        ];
    }

    /** @return array<string, mixed> */
    public function templateData(): array
    {
        $data = $this->safe()->only(self::FIELDS);

        foreach ($data as $key => $value) {
            $data[$key] = blank($value) ? null : trim((string) $value);
        }

        return [...$data, 'is_active' => $this->boolean('is_active')];
    }
}
