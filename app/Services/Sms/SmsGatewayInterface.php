<?php

declare(strict_types=1);

namespace App\Services\Sms;

/** A provider that can deliver one text message. Add providers with SmsManager::extend(). */
interface SmsGatewayInterface
{
    public function send(SmsMessage $message): SmsResult;
}
