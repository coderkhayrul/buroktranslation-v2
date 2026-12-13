<?php

declare(strict_types=1);

use App\Services\Payments\Drivers\BankTransferDriver;
use App\Services\Payments\Drivers\PayPalGatewayDriver;
use App\Services\Payments\Drivers\StripeGatewayDriver;

/*
| Payment gateways. Credentials, on/off and sandbox/live are edited in
| System -> Settings -> Payment gateways (stored encrypted); this file only says
| which driver class serves each gateway and which saved keys it needs.
| To add a gateway: add a PaymentGateway case, a driver implementing
| PaymentGatewayInterface, an entry here and its fields in the settings form.
*/

return [

    'currency' => 'USD',

    'gateways' => [
        'stripe' => [
            'driver' => StripeGatewayDriver::class,
            'settings_prefix' => 'stripe',
            'modes' => true,
            'required' => ['secret_key', 'webhook_secret'],
        ],
        'paypal' => [
            'driver' => PayPalGatewayDriver::class,
            'settings_prefix' => 'paypal',
            'modes' => true,
            'required' => ['client_id', 'client_secret', 'webhook_id'],
        ],
        'bank_transfer' => [
            'driver' => BankTransferDriver::class,
            'settings_prefix' => 'bank',
            'modes' => false,
            'required' => ['account_name', 'name', 'account_number'], // setting bank_name, without its prefix
        ],
    ],

    'http_timeout' => (int) env('PAYMENT_HTTP_TIMEOUT', 20),

    // Stripe rejects webhook events signed longer ago than this (replay protection).
    'webhook_tolerance_seconds' => 300,

];
