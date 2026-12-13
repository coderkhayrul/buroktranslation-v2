<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Finance;

use App\Services\Pricing\Money;

/** Turns a validated dollar amount ("12", "12.5", "12.50") into cents. */
trait MoneyInput
{
    protected function cents(string $field): ?int
    {
        $value = $this->validated($field);

        return $value === null || $value === '' ? null : Money::toCents(number_format((float) $value, 2, '.', ''));
    }
}
