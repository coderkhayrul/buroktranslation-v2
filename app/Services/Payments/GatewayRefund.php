<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\RefundStatus;

final readonly class GatewayRefund
{
    public function __construct(
        public RefundStatus $status,   // Succeeded, Processing (confirmed later by webhook) or Failed
        public ?string $reference = null,
        public ?string $failureReason = null,
    ) {}
}
