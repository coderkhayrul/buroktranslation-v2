<?php

declare(strict_types=1);

namespace App\Services\Sms;

final readonly class SmsMessage
{
    /** @param string $to Recipient in E.164 format, e.g. +18005550199 */
    public function __construct(
        public string $to,
        public string $body,
        public ?string $from = null,
    ) {}
}
