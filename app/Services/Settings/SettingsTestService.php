<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Enums\ActivityCategory;
use App\Mail\SettingsTestMail;
use App\Models\Admin;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Sms\SmsException;
use App\Services\Sms\SmsManager;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * "Send test email" and "Send test SMS". Both send synchronously, using the saved settings,
 * so the admin gets the provider's answer on the page.
 */
class SettingsTestService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly SmsManager $sms,
        private readonly ActivityLogService $activity,
    ) {}

    /** @return array{ok: bool, message: string} */
    public function sendEmail(string $to, Admin $by): array
    {
        $mailer = (string) $this->settings->get('mail.mailer');

        if (array_key_exists($mailer, RuntimeConfigLoader::MAILER_PACKAGES) && ! RuntimeConfigLoader::mailerAvailable($mailer)) {
            return $this->result(false, sprintf('The %s driver needs a package that isn\'t installed: composer require %s', $mailer, RuntimeConfigLoader::MAILER_PACKAGES[$mailer] ?? ''), 'mail', $to, $by);
        }

        try {
            Mail::to($to)->send(new SettingsTestMail((string) $this->settings->get('general.site_name'), $mailer, $by->name));
        } catch (Throwable $e) {
            Log::warning('Test email failed.', ['mailer' => $mailer, 'error' => $e->getMessage()]);

            return $this->result(false, 'Sending failed: '.mb_substr($e->getMessage(), 0, 300), 'mail', $to, $by);
        }

        $note = $mailer === 'log' ? ' The "log" driver writes it to storage/logs instead of sending it.' : '';

        return $this->result(true, "Test email sent to $to.".$note, 'mail', $to, $by);
    }

    /** @return array{ok: bool, message: string} */
    public function sendSms(string $to, Admin $by): array
    {
        try {
            $result = $this->sms->send($to, sprintf('Test SMS from %s. Your SMS settings work.', $this->settings->get('general.site_name')));
        } catch (SmsException $e) {
            return $this->result(false, $e->getMessage(), 'sms', $to, $by);
        }

        return $result->successful
            ? $this->result(true, "Test SMS sent to $to.".($result->messageId ? " Message ID: {$result->messageId}." : ''), 'sms', $to, $by)
            : $this->result(false, 'Sending failed: '.$result->error, 'sms', $to, $by);
    }

    /** @return array{ok: bool, message: string} */
    private function result(bool $ok, string $message, string $channel, string $to, Admin $by): array
    {
        $this->activity->log(
            ActivityCategory::Admin,
            sprintf('settings.%s_test_%s', $channel, $ok ? 'sent' : 'failed'),
            sprintf('%s test %s to %s', $channel === 'mail' ? 'Email' : 'SMS', $ok ? 'sent' : 'failed', $to),
            null,
            ['channel' => $channel, 'error' => $ok ? null : $message],
            $by,
        );

        return ['ok' => $ok, 'message' => $message];
    }
}
