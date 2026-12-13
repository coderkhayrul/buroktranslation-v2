<?php

declare(strict_types=1);

namespace App\Services\Payments;

use RuntimeException;

/** A webhook did not come from the gateway (bad or missing signature, or replayed). */
class InvalidWebhookSignature extends RuntimeException {}
