<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Services\Pricing\Money;
use App\Services\Pricing\Quote;
use App\Services\Pricing\QuoteLine;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Quote payload shared by the website and (later) mobile apps.
 * Amounts come as cents (for maths) and as fixed 2-decimal strings (for display).
 *
 * @property-read Quote $resource
 */
class QuoteResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $quote = $this->resource;

        return [
            'currency' => Quote::CURRENCY,
            'service' => $quote->service->value,
            'service_label' => $quote->service->label(),
            'quantity' => $quote->quantity,
            'unit' => $quote->service->unit(),
            'minimum_applied' => $quote->minimumApplied,
            'lines' => array_map(fn (QuoteLine $line): array => [
                'key' => $line->key,
                'label' => $line->label,
                'amount' => Money::format($line->amountCents),
                'amount_cents' => $line->amountCents,
                'note' => $line->note,
            ], $quote->lines),
            'subtotal' => Money::format($quote->subtotalCents),
            'subtotal_cents' => $quote->subtotalCents,
            'discount' => Money::format($quote->discountCents),
            'discount_cents' => $quote->discountCents,
            'total' => Money::format($quote->totalCents),
            'total_cents' => $quote->totalCents,
            'promo' => $quote->promo === null ? null : [
                'code' => $quote->promo->code,
                'applied' => $quote->promo->applied,
                'message' => $quote->promo->message,
            ],
        ];
    }
}
