<?php

declare(strict_types=1);

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsException;
use App\Services\Sms\SmsGatewayInterface;
use App\Services\Sms\SmsMessage;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Twilio Programmable Messaging over its REST API (no SDK needed).
 * api_key = Account SID, api_secret = Auth Token, sender_id = Twilio number or Messaging Service SID.
 */
class TwilioSmsDriver implements SmsGatewayInterface
{
    private const ENDPOINT = 'https://api.twilio.com/2010-04-01/Accounts/%s/Messages.json';

    public function __construct(
        private readonly ?string $accountSid,
        private readonly ?string $authToken,
        private readonly ?string $from,
    ) {
        if (blank($this->accountSid) || blank($this->authToken) || blank($this->from)) {
            throw new SmsException('Twilio needs an Account SID, Auth Token and sender.');
        }
    }

    public function send(SmsMessage $message): SmsResult
    {
        $from = $message->from ?? $this->from;
        $payload = ['To' => $message->to, 'Body' => $message->body];
        // A Messaging Service SID (MG...) is sent as MessagingServiceSid instead of From.
        $payload[str_starts_with((string) $from, 'MG') ? 'MessagingServiceSid' : 'From'] = $from;

        try {
            $response = Http::asForm()
                ->withBasicAuth((string) $this->accountSid, (string) $this->authToken)
                ->timeout(15)
                ->post(sprintf(self::ENDPOINT, rawurlencode((string) $this->accountSid)), $payload);
        } catch (ConnectionException $e) {
            return SmsResult::failed('Could not reach Twilio: '.$e->getMessage());
        }

        if ($response->failed()) {
            return SmsResult::failed(sprintf('Twilio returned %d: %s', $response->status(), $response->json('message') ?? 'unknown error'));
        }

        return SmsResult::sent($response->json('sid'));
    }
}
