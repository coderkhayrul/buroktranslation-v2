<?php

declare(strict_types=1);

namespace App\Services\Sms;

use RuntimeException;

/** SMS is switched off or not configured well enough to send. */
class SmsException extends RuntimeException {}
