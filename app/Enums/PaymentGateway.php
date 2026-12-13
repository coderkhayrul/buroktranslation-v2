<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentGateway: string
{
    case Stripe = 'stripe';
    case PayPal = 'paypal';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Stripe => 'Card (Stripe)',
            self::PayPal => 'PayPal',
            self::BankTransfer => 'Bank transfer',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Stripe => 'fa-credit-card',
            self::PayPal => 'fa-brands fa-paypal',
            self::BankTransfer => 'fa-building-columns',
        };
    }
}
