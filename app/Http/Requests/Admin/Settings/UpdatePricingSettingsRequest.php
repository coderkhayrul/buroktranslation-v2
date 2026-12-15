<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Settings;

class UpdatePricingSettingsRequest extends SettingsRequest
{
    private const MONEY = 'regex:/^\d{1,5}(\.\d{1,2})?$/';

    public function group(): string
    {
        return 'pricing';
    }

    public function rules(): array
    {
        return [
            'certified_page_rate' => ['required', self::MONEY],
            'standard_word_rate' => ['required', 'regex:/^\d{1,2}(\.\d{1,4})?$/'],
            'standard_minimum' => ['required', self::MONEY],
            'rush_surcharge_percent' => ['required', 'integer', 'min:0', 'max:500'],
            'notarization_fee' => ['required', self::MONEY],
            'apostille_fee' => ['required', self::MONEY],
            'printed_copy_shipping_fee' => ['required', self::MONEY],
            'shipping_overnight_fee' => ['required', self::MONEY],
            'shipping_international_fee' => ['required', self::MONEY],
        ];
    }

    public function messages(): array
    {
        return [
            'regex' => 'Enter an amount like 19.95.',
            'standard_word_rate.regex' => 'Enter an amount like 0.08 (up to 4 decimals).',
        ];
    }

    /** Amounts as fixed decimal strings ("22.00", "0.08"), so they compare and display consistently. */
    public function settings(): array
    {
        $values = parent::settings();

        foreach ($values as $key => $value) {
            $values[$key] = match ($key) {
                'rush_surcharge_percent' => (int) $value,
                'standard_word_rate' => self::decimal((string) $value, 4),
                default => self::decimal((string) $value, 2),
            };
        }

        return $values;
    }

    /** "0.0800" -> "0.08", "22" -> "22.00": at least 2 decimals, trailing zeros trimmed beyond that. */
    private static function decimal(string $value, int $max): string
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $fraction = rtrim(str_pad($fraction, $max, '0'), '0');

        return $whole.'.'.str_pad($fraction, 2, '0');
    }
}
