<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Services\Settings\RuntimeConfigLoader;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMailSettingsRequest extends SettingsRequest
{
    public function group(): string
    {
        return 'mail';
    }

    public function rules(): array
    {
        $smtp = fn (mixed ...$rules): array => [Rule::requiredIf($this->input('mailer') === 'smtp'), 'nullable', ...$rules];

        return [
            'mailer' => ['required', Rule::in(array_keys(RuntimeConfigLoader::MAILERS))],
            'host' => $smtp('string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'),
            'port' => $smtp('integer', 'between:1,65535'),
            'encryption' => $smtp(Rule::in(['tls', 'ssl', 'none'])),
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email:rfc', 'max:255'],
            'from_name' => ['required', 'string', 'max:100'],
            'ses_key' => [Rule::requiredIf($this->input('mailer') === 'ses'), 'nullable', 'string', 'max:128'],
            'ses_secret' => ['nullable', 'string', 'max:255'],
            'ses_region' => [Rule::requiredIf($this->input('mailer') === 'ses'), 'nullable', 'regex:/^[a-z]{2}(-[a-z]+)+-\d$/'],
            'mailgun_domain' => [Rule::requiredIf($this->input('mailer') === 'mailgun'), 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'mailgun_secret' => ['nullable', 'string', 'max:255'],
            'mailgun_endpoint' => ['nullable', Rule::in(['api.mailgun.net', 'api.eu.mailgun.net'])],
            'postmark_token' => ['nullable', 'string', 'max:255'],
            'clear_secrets' => ['nullable', 'array'],
            'clear_secrets.*' => ['string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                match ($this->input('mailer')) {
                    'ses' => $this->requireSecrets($validator, ['ses_secret']),
                    'mailgun' => $this->requireSecrets($validator, ['mailgun_secret']),
                    'postmark' => $this->requireSecrets($validator, ['postmark_token']),
                    default => null,
                };
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'host' => 'SMTP host',
            'port' => 'SMTP port',
            'ses_key' => 'AWS access key ID',
            'ses_secret' => 'AWS secret access key',
            'ses_region' => 'AWS region',
            'mailgun_domain' => 'Mailgun domain',
            'mailgun_secret' => 'Mailgun API key',
            'postmark_token' => 'Postmark server token',
            'from_address' => 'from address',
            'from_name' => 'from name',
        ];
    }

    public function settings(): array
    {
        $values = parent::settings();
        $values['port'] = isset($values['port']) ? (int) $values['port'] : null;

        return array_filter($values, fn (mixed $value, string $key): bool => $key !== 'port' || $value !== null, ARRAY_FILTER_USE_BOTH);
    }
}
