<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

use App\Services\Sms\Drivers\CustomHttpSmsDriver;
use App\Services\Sms\SmsManager;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateSmsSettingsRequest extends SettingsRequest
{
    private const PARAM = 'regex:/^[A-Za-z0-9_.\-\[\]]{1,40}$/';

    public function group(): string
    {
        return 'sms';
    }

    public function rules(): array
    {
        $custom = $this->input('driver') === 'custom_http';

        return [
            ...$this->booleanRules(),
            'driver' => ['required', Rule::in(app(SmsManager::class)->availableDrivers())],
            'api_key' => ['nullable', 'string', 'max:255'],
            'api_secret' => ['nullable', 'string', 'max:255'],
            // Alphanumeric sender (up to 11 chars), a phone number, or a Twilio Messaging Service SID.
            'sender_id' => [Rule::requiredIf($this->boolean('enabled') && $this->input('driver') === 'twilio'), 'nullable', 'string', 'max:34', 'regex:/^(\+?[0-9]{6,15}|[A-Za-z0-9 ]{1,11}|MG[0-9a-f]{32})$/'],
            'custom_url' => [Rule::requiredIf($custom), 'nullable', 'url:https', 'max:255'],
            'custom_method' => [Rule::requiredIf($custom), 'nullable', Rule::in(['GET', 'POST'])],
            'custom_auth' => [Rule::requiredIf($custom), 'nullable', Rule::in(CustomHttpSmsDriver::AUTH_MODES)],
            'custom_to_param' => ['nullable', self::PARAM],
            'custom_message_param' => ['nullable', self::PARAM],
            'custom_sender_param' => ['nullable', self::PARAM],
            'clear_secrets' => ['nullable', 'array'],
            'clear_secrets.*' => ['string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->boolean('enabled')) {
                    return;
                }

                $needed = match (true) {
                    $this->input('driver') === 'twilio' => ['api_key', 'api_secret'],
                    $this->input('custom_auth') === 'basic' => ['api_key', 'api_secret'],
                    in_array($this->input('custom_auth'), ['bearer', 'params'], true) => ['api_key'],
                    default => [],
                };

                $this->requireSecrets($validator, $needed);
            },
        ];
    }

    public function attributes(): array
    {
        return $this->input('driver') === 'twilio'
            ? ['api_key' => 'Account SID', 'api_secret' => 'Auth Token', 'sender_id' => 'sender']
            : ['api_key' => 'API key', 'api_secret' => 'API secret', 'custom_url' => 'API URL', 'sender_id' => 'sender ID'];
    }

    public function messages(): array
    {
        return [
            'sender_id.regex' => 'Use a phone number like +18005550199, up to 11 letters and numbers, or a Messaging Service SID.',
            'custom_url.url' => 'Enter the full https:// address of the API.',
            'custom_*_param.regex' => 'Use letters, numbers, _ - . [ ] only.',
        ];
    }
}
