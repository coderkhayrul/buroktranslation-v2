<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use Illuminate\Validation\Validator;

class UpdateNotificationSettingsRequest extends SettingsRequest
{
    private const MAX_RECIPIENTS = 10;

    public function group(): string
    {
        return 'notifications';
    }

    public function rules(): array
    {
        return [
            ...$this->booleanRules(),
            'admin_recipients' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $emails = $this->recipients();

                if (count($emails) > self::MAX_RECIPIENTS) {
                    $validator->errors()->add('admin_recipients', 'Add up to '.self::MAX_RECIPIENTS.' addresses.');
                }

                foreach ($emails as $email) {
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $validator->errors()->add('admin_recipients', "\"$email\" isn't a valid email address.");
                        break;
                    }
                }
            },
        ];
    }

    public function settings(): array
    {
        $values = parent::settings();
        // Stored one per line, lowercased and de-duplicated.
        $values['admin_recipients'] = $this->recipients() === [] ? null : implode("\n", $this->recipients());

        return $values;
    }

    /** @return list<string> */
    private function recipients(): array
    {
        $parts = preg_split('/[\s,;]+/', mb_strtolower((string) $this->input('admin_recipients'))) ?: [];

        return array_values(array_unique(array_filter($parts)));
    }
}
