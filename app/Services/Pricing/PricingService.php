<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ServiceType;
use App\Services\Settings\SettingService;

/**
 * Prices an order from the rates in System -> Settings -> Pricing.
 *
 *   Certified:  pages × page rate
 *   Standard:   words × word rate, but never less than the minimum order
 *   Rush:       + the rush percentage of the translation price (not of add-ons)
 *   Apostille:  apostille fee; notarization is then included at no charge
 *   Notarized:  notarization fee (when no apostille)
 *   Printed:    one shipping fee for the printed copy
 *   Promo code: discount on the whole subtotal
 *   Business:   a business account's own page / word rate replaces the standard one
 *
 * All maths is in integer cents (micros for the per-word rate), rounded half up per line.
 */
class PricingService
{
    public const MAX_PAGES = 500;
    public const MAX_WORDS = 500_000;

    public function __construct(
        private readonly SettingService $settings,
        private readonly PromoCodeService $promos,
    ) {}

    public function quote(QuoteInput $input): Quote
    {
        $rates = $this->settings->group('pricing');
        $lines = [];
        $minimumApplied = false;

        if ($input->service === ServiceType::Certified) {
            $quantity = max(1, min($input->pages, self::MAX_PAGES));
            $rate = $input->pageRateCents ?? Money::toCents($rates['certified_page_rate']);
            $translation = $quantity * $rate;
            $label = sprintf('Translation, %d %s × %s', $quantity, $quantity === 1 ? 'page' : 'pages', Money::display($rate));
        } else {
            $quantity = max(1, min($input->words, self::MAX_WORDS));
            $byWords = Money::microsToCents($quantity * ($input->wordRateMicros ?? Money::toMicros($rates['standard_word_rate'])));
            $minimum = Money::toCents($rates['standard_minimum']);
            $minimumApplied = $byWords < $minimum;
            $translation = max($byWords, $minimum);
            $label = sprintf('Translation, %s %s', number_format($quantity), $quantity === 1 ? 'word' : 'words');
        }

        $businessRate = $input->service === ServiceType::Certified ? $input->pageRateCents !== null : $input->wordRateMicros !== null;
        $lines[] = new QuoteLine('translation', $label, $translation, $minimumApplied ? 'Minimum order' : ($businessRate ? 'Business rate' : null));

        if ($input->rush) {
            $percent = (int) $rates['rush_surcharge_percent'];
            $lines[] = new QuoteLine('rush', "Rush delivery (+{$percent}%)", Money::percentOf($translation, $percent));
        }

        if ($input->apostille) {
            $lines[] = new QuoteLine('apostille', 'Apostille', Money::toCents($rates['apostille_fee']));
            $lines[] = new QuoteLine('notarization', 'Notarization', 0, 'Included');
        } elseif ($input->notarization) {
            $lines[] = new QuoteLine('notarization', 'Notarization', Money::toCents($rates['notarization_fee']));
        }

        if ($input->printedCopy) {
            $method = $input->shippingMethod;
            $lines[] = new QuoteLine('printed_copy', 'Printed copy and shipping ('.$method->label().')', Money::toCents((string) $rates[$method->settingKey()]));
        }

        $subtotal = array_sum(array_map(fn (QuoteLine $line): int => $line->amountCents, $lines));
        $promo = $input->promoCode !== null ? $this->promos->check($input->promoCode, $subtotal) : null;
        $discount = $promo?->applied ? $promo->discountCents : 0;

        return new Quote(
            service: $input->service,
            quantity: $quantity,
            lines: $lines,
            subtotalCents: $subtotal,
            discountCents: $discount,
            totalCents: $subtotal - $discount,
            minimumApplied: $minimumApplied,
            promo: $promo,
        );
    }
}
