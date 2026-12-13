<?php

declare(strict_types=1);

namespace App\Services\Payments;

use RuntimeException;

/** A payment action failed. The message is safe to show to customers and admins. */
class PaymentException extends RuntimeException {}
