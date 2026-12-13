<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Illuminate\Contracts\Config\Repository as Config;

/**
 * Copies saved settings into Laravel's runtime config.
 *
 * Mail is applied the first time the mail manager is resolved (see
 * AppServiceProvider), so requests that send no mail never read settings for it.
 */
class RuntimeConfigLoader
{
    /** Mail drivers offered in the admin, with the class each needs installed (null = built in). */
    public const MAILERS = [
        'smtp' => null,
        'ses' => \Aws\Ses\SesClient::class,
        'mailgun' => \Symfony\Component\Mailer\Bridge\Mailgun\Transport\MailgunTransportFactory::class,
        'postmark' => \Symfony\Component\Mailer\Bridge\Postmark\Transport\PostmarkTransportFactory::class,
        'log' => null,
    ];

    /** Composer packages to install for a driver that isn't available. */
    public const MAILER_PACKAGES = [
        'ses' => 'aws/aws-sdk-php',
        'mailgun' => 'symfony/mailgun-mailer symfony/http-client',
        'postmark' => 'symfony/postmark-mailer symfony/http-client',
    ];

    public function __construct(
        private readonly SettingService $settings,
        private readonly Config $config,
    ) {}

    public static function mailerAvailable(string $mailer): bool
    {
        if (! array_key_exists($mailer, self::MAILERS)) {
            return false;
        }

        $class = self::MAILERS[$mailer];

        return $class === null || class_exists($class);
    }

    public function applyMail(): void
    {
        $mail = $this->settings->group('mail');
        // An unknown value (e.g. "array" from phpunit.xml) leaves the configured mailer alone.
        $mailer = array_key_exists((string) $mail['mailer'], self::MAILERS) ? $mail['mailer'] : $this->config->get('mail.default');

        $this->config->set([
            'app.name' => $this->settings->get('general.site_name', $this->config->get('app.name')),
            'mail.default' => $mailer,
            'mail.from.address' => $mail['from_address'],
            'mail.from.name' => $mail['from_name'],

            'mail.mailers.smtp.host' => $mail['host'],
            'mail.mailers.smtp.port' => (int) $mail['port'],
            // "ssl" = implicit TLS (smtps, usually port 465); "tls" = STARTTLS on plain smtp (587).
            'mail.mailers.smtp.scheme' => $mail['encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => $mail['username'],
            'mail.mailers.smtp.password' => $mail['password'],
            'mail.mailers.smtp.url' => null,

            'mail.mailers.mailgun' => ['transport' => 'mailgun'],
            'services.mailgun' => [
                'domain' => $mail['mailgun_domain'],
                'secret' => $mail['mailgun_secret'],
                'endpoint' => $mail['mailgun_endpoint'],
                'scheme' => 'https',
            ],
            'services.postmark.key' => $mail['postmark_token'],
            'services.ses.key' => $mail['ses_key'],
            'services.ses.secret' => $mail['ses_secret'],
            'services.ses.region' => $mail['ses_region'],
        ]);
    }
}
