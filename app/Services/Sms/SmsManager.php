<?php

declare(strict_types=1);

namespace App\Services\Sms;

use App\Enums\NotificationEvent;
use App\Services\Settings\SettingService;
use App\Services\Sms\Drivers\CustomHttpSmsDriver;
use App\Services\Sms\Drivers\TwilioSmsDriver;
use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Builds the SMS driver chosen in System -> Settings -> SMS and sends through it.
 *
 * Register another provider (e.g. in a service provider):
 *   app(SmsManager::class)->extend('vonage', fn (array $config) => new VonageSmsDriver(...));
 */
class SmsManager
{
    /** Built-in drivers and their labels. */
    public const DRIVERS = [
        'twilio' => 'Twilio',
        'custom_http' => 'Custom HTTP API',
    ];

    /** @var array<string, Closure(array<string, mixed>): SmsGatewayInterface> */
    private array $extensions = [];

    public function __construct(private readonly SettingService $settings) {}

    /** @param Closure(array<string, mixed>): SmsGatewayInterface $factory */
    public function extend(string $driver, Closure $factory): void
    {
        $this->extensions[$driver] = $factory;
    }

    /** @return list<string> */
    public function availableDrivers(): array
    {
        return array_values(array_unique([...array_keys(self::DRIVERS), ...array_keys($this->extensions)]));
    }

    /** @return array<string, string> driver => label, for the settings form */
    public function driverLabels(): array
    {
        $labels = [];
        foreach ($this->availableDrivers() as $driver) {
            $labels[$driver] = self::DRIVERS[$driver] ?? Str::headline($driver);
        }

        return $labels;
    }

    public function enabled(): bool
    {
        return (bool) $this->settings->get('sms.enabled');
    }

    /** SMS is on, and this event's SMS toggle is on. */
    public function enabledFor(NotificationEvent $event): bool
    {
        return $this->enabled() && (bool) $this->settings->get('sms.event_'.$event->value);
    }

    /**
     * The configured driver (or another by name). Built fresh each call so saved changes apply at once.
     *
     * @throws SmsException when the driver is unknown or missing credentials
     */
    public function driver(?string $name = null): SmsGatewayInterface
    {
        $config = $this->settings->group('sms');
        $name ??= (string) $config['driver'];

        if (isset($this->extensions[$name])) {
            return ($this->extensions[$name])($config);
        }

        return match ($name) {
            'twilio' => new TwilioSmsDriver($config['api_key'], $config['api_secret'], $config['sender_id']),
            'custom_http' => new CustomHttpSmsDriver($config),
            default => throw new SmsException("Unknown SMS driver [$name]."),
        };
    }

    /**
     * Send one message through the configured driver.
     *
     * @throws SmsException when SMS is switched off or not configured
     */
    public function send(string $to, string $body): SmsResult
    {
        if (! $this->enabled()) {
            throw new SmsException('SMS is switched off in System -> Settings -> SMS.');
        }

        $result = $this->driver()->send(new SmsMessage($to, $body));

        if (! $result->successful) {
            Log::warning('SMS not sent.', ['driver' => $this->settings->get('sms.driver'), 'error' => $result->error]);
        }

        return $result;
    }
}
