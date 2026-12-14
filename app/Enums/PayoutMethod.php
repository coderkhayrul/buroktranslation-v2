<?php

declare(strict_types=1);

namespace App\Enums;

enum PayoutMethod: string
{
    case Bank = 'bank';
    case PayPal = 'paypal';
    case Payoneer = 'payoneer';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Bank transfer',
            self::PayPal => 'PayPal',
            self::Payoneer => 'Payoneer',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Bank => 'fa-solid fa-building-columns',
            self::PayPal => 'fa-brands fa-paypal',
            self::Payoneer => 'fa-solid fa-wallet',
        };
    }

    /**
     * The details a linguist enters for this method: key => [label, max length, input type].
     *
     * @return array<string, array{0: string, 1: int, 2: string}>
     */
    public function fields(): array
    {
        return match ($this) {
            self::Bank => [
                'account_name' => ['Account holder name', 120, 'text'],
                'bank_name' => ['Bank name', 120, 'text'],
                'account_number' => ['Account number or IBAN', 40, 'text'],
                'swift' => ['SWIFT / BIC or routing number', 20, 'text'],
                'bank_country' => ['Bank country', 60, 'text'],
            ],
            self::PayPal, self::Payoneer => [
                'email' => [$this->label().' email', 255, 'email'],
            ],
        };
    }
}
