<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\GatewayMode;
use App\Enums\PaymentGateway;
use App\Services\Settings\SettingService;
use InvalidArgumentException;

/**
 * Builds the driver for each gateway from its saved settings (on/off, sandbox/live, credentials).
 * Driver classes are listed in config/payments.php; extend() swaps or adds one.
 */
class PaymentGatewayManager
{
    /** @var array<string, callable(GatewayConfig): PaymentGatewayInterface> */
    private array $custom = [];

    public function __construct(private readonly SettingService $settings) {}

    /** @param callable(GatewayConfig): PaymentGatewayInterface $factory */
    public function extend(PaymentGateway $gateway, callable $factory): void
    {
        $this->custom[$gateway->value] = $factory;
    }

    public function driver(PaymentGateway $gateway): PaymentGatewayInterface
    {
        $config = $this->config($gateway);

        if (isset($this->custom[$gateway->value])) {
            return ($this->custom[$gateway->value])($config);
        }

        $class = config("payments.gateways.{$gateway->value}.driver") ?? throw new InvalidArgumentException("No payment driver for [{$gateway->value}].");

        return new $class($config);
    }

    /** The gateway's switch, mode and the credentials for that mode (keys without their prefix). */
    public function config(PaymentGateway $gateway): GatewayConfig
    {
        $definition = config("payments.gateways.{$gateway->value}");
        $prefix = $definition['settings_prefix'];
        $values = $this->settings->group('payments');

        $mode = $definition['modes']
            ? (GatewayMode::tryFrom((string) ($values["{$prefix}_mode"] ?? '')) ?? GatewayMode::Sandbox)
            : GatewayMode::Live;
        $keyPrefix = $definition['modes'] ? "{$prefix}_{$mode->value}_" : "{$prefix}_";
        $credentials = [];

        foreach ($values as $key => $value) {
            if (str_starts_with($key, $keyPrefix) && ! in_array($key, ["{$prefix}_enabled", "{$prefix}_mode"], true)) {
                $credentials[substr($key, strlen($keyPrefix))] = $value === null ? null : (string) $value;
            }
        }

        return new GatewayConfig((bool) ($values["{$prefix}_enabled"] ?? false), $mode, $credentials, $definition['required']);
    }

    /** Switched on and fully set up, in display order. @return list<PaymentGateway> */
    public function available(): array
    {
        return array_values(array_filter(PaymentGateway::cases(), function (PaymentGateway $gateway): bool {
            $config = $this->config($gateway);

            return $config->enabled && $config->isComplete();
        }));
    }

    public function isAvailable(PaymentGateway $gateway): bool
    {
        return in_array($gateway, $this->available(), true);
    }
}
