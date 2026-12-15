<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Sms\SmsException;
use App\Services\Sms\SmsManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/** One text message, sent on the queue so checkout and admin actions never wait for the SMS provider. */
class SendSmsMessage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(#[\SensitiveParameter] public readonly string $to, public readonly string $body) {}

    public function handle(SmsManager $sms): void
    {
        try {
            $sms->send($this->to, $this->body);
        } catch (SmsException $e) {
            // Switched off or not configured since the message was queued: nothing to retry.
            Log::info('SMS skipped: '.$e->getMessage());
        }
    }
}
