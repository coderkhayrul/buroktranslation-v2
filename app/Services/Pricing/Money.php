<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use InvalidArgumentException;

/**
 * Exact money maths for USD without floats.
 *
 * Amounts are integers: cents for prices, and "micros" (1/10,000 of a dollar)
 * where a rate has more than 2 decimals, such as $0.085 per word.
 * Rounding is half up, done once when a line amount is turned into cents.
 */
final class Money
{
    public const MICROS_PER_CENT = 100;

    /** "22", "0.085", "19.95" -> micros. Accepts up to 4 decimals. */
    public static function toMicros(string|int $amount): int
    {
        $amount = trim((string) $amount);

        if (! preg_match('/^(\d{1,9})(?:\.(\d{1,4}))?$/', $amount, $parts)) {
            throw new InvalidArgumentException("Not a valid amount: [$amount].");
        }

        return (int) $parts[1] * 10_000 + (int) str_pad($parts[2] ?? '', 4, '0');
    }

    /** "19.95" -> 1995. */
    public static function toCents(string|int $amount): int
    {
        return self::microsToCents(self::toMicros($amount));
    }

    public static function microsToCents(int $micros): int
    {
        return intdiv($micros + intdiv(self::MICROS_PER_CENT, 2), self::MICROS_PER_CENT);
    }

    /** $percent of $cents, rounded half up. $percent may have 2 decimals ("12.5"). */
    public static function percentOf(int $cents, string|int $percent): int
    {
        $hundredths = intdiv(self::toMicros($percent), 100); // 12.5 -> 1250

        return intdiv($cents * $hundredths + 5_000, 10_000);
    }

    /** 1995 -> "19.95" */
    public static function format(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 1995 -> "$19.95" */
    public static function display(int $cents): string
    {
        $formatted = number_format(abs($cents) / 100, 2);

        return ($cents < 0 ? '-$' : '$').$formatted;
    }

    /** A unit rate in micros: 450 -> "$0.045", 120000 -> "$12" (up to 4 decimals, no trailing zeros). */
    public static function displayRate(int $micros): string
    {
        $value = rtrim(rtrim(number_format($micros / 10_000, 4, '.', ','), '0'), '.');

        return '$'.$value;
    }

    /** A unit rate in micros for a form field: 450 -> "0.045". */
    public static function formatRate(int $micros): string
    {
        return rtrim(rtrim(number_format($micros / 10_000, 4, '.', ''), '0'), '.');
    }

    /** A price from settings for display: "22.00" -> "$22", "0.10" -> "$0.10", "0.045" -> "$0.045", "19.95" -> "$19.95". */
    public static function displayPrice(string|int $amount): string
    {
        $value = self::formatRate(self::toMicros($amount));

        if (str_contains($value, '.') && strlen(substr($value, strpos($value, '.') + 1)) < 2) {
            $value .= '0';
        }

        return '$'.number_format((float) $value, str_contains($value, '.') ? strlen(substr($value, strpos($value, '.') + 1)) : 0);
    }
}
