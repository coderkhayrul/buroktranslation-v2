<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\DiscountType;
use App\Models\PromoCode;
use Illuminate\Support\Carbon;

/**
 * Checks promo codes and works out their discount. Does not record a use:
 * that happens when an order is paid.
 */
class PromoCodeService
{
    public function check(string $code, int $subtotalCents, ?Carbon $now = null): PromoResult
    {
        $now ??= Carbon::now();
        $code = mb_strtoupper(trim($code));
        $promo = PromoCode::query()->where('code', $code)->first();

        // Unknown and switched-off codes get the same answer, so codes can't be probed.
        if ($promo === null || ! $promo->is_active) {
            return PromoResult::rejected($code, "That code isn't valid. Check the spelling and try again.");
        }

        if ($promo->starts_at !== null && $promo->starts_at->isAfter($now)) {
            return PromoResult::rejected($code, "This code isn't active yet.");
        }

        if ($promo->expires_at !== null && $promo->expires_at->isBefore($now)) {
            return PromoResult::rejected($code, 'This code has expired.');
        }

        if ($promo->max_redemptions !== null && $promo->redemptions_count >= $promo->max_redemptions) {
            return PromoResult::rejected($code, 'This code has been fully used.');
        }

        if ($promo->min_subtotal !== null && $subtotalCents < Money::toCents((string) $promo->min_subtotal)) {
            return PromoResult::rejected($code, sprintf('This code needs an order of at least %s.', Money::display(Money::toCents((string) $promo->min_subtotal))));
        }

        $discount = $this->discount($promo, $subtotalCents);

        if ($discount <= 0) {
            return PromoResult::rejected($code, "This code doesn't reduce this order.");
        }

        $what = $promo->discount_type === DiscountType::Percent
            ? rtrim(rtrim((string) $promo->discount_value, '0'), '.').'% off'
            : Money::display(Money::toCents((string) $promo->discount_value)).' off';

        return PromoResult::applied($promo, $discount, "{$promo->code} applied: {$what}.");
    }

    private function discount(PromoCode $promo, int $subtotalCents): int
    {
        $discount = $promo->discount_type === DiscountType::Percent
            ? Money::percentOf($subtotalCents, (string) $promo->discount_value)
            : Money::toCents((string) $promo->discount_value);

        if ($promo->max_discount !== null) {
            $discount = min($discount, Money::toCents((string) $promo->max_discount));
        }

        return min($discount, $subtotalCents); // never below zero
    }
}
