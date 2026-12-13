<?php

declare(strict_types=1);

namespace App\Services\Sms\Drivers;

use App\Services\Sms\SmsException;
use App\Services\Sms\SmsGatewayInterface;
use App\Services\Sms\SmsMessage;
use App\Services\Sms\SmsResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Any HTTPS SMS API that takes the recipient, text and sender as named fields.
 * Fields go in the JSON body for POST, or the query string for GET.
 */
class CustomHttpSmsDriver implements SmsGatewayInterface
{
    public const AUTH_MODES = ['bearer', 'basic', 'params', 'none'];

    /** @param array<string, mixed> $config the "sms" settings group */
    public function __construct(private readonly array $config)
    {
        if (blank($config['custom_url']) || ! str_starts_with((string) $config['custom_url'], 'https://')) {
            throw new SmsException('The custom SMS gateway needs an https:// URL.');
        }
    }

    public function send(SmsMessage $message): SmsResult
    {
        $fields = array_filter([
            $this->config['custom_to_param'] ?: 'to' => $message->to,
            $this->config['custom_message_param'] ?: 'message' => $message->body,
            $this->config['custom_sender_param'] ?: 'from' => $message->from ?? $this->config['sender_id'],
        ], fn (mixed $value): bool => filled($value));

        if ($this->config['custom_auth'] === 'params') {
            $fields += array_filter(['api_key' => $this->config['api_key'], 'api_secret' => $this->config['api_secret']]);
        }

        try {
            $request = $this->authenticate(Http::acceptJson()->timeout(15));
            $response = strtoupper((string) $this->config['custom_method']) === 'GET'
                ? $request->get($this->config['custom_url'], $fields)
                : $request->asJson()->post($this->config['custom_url'], $fields);
        } catch (ConnectionException $e) {
            return SmsResult::failed('Could not reach the SMS gateway: '.$e->getMessage());
        }

        if ($response->failed()) {
            return SmsResult::failed(sprintf('Gateway returned %d: %s', $response->status(), mb_substr($response->body(), 0, 200)));
        }

        $id = $response->json('id') ?? $response->json('message_id') ?? $response->json('data.id');

        return SmsResult::sent(is_scalar($id) ? (string) $id : null);
    }

    private function authenticate(PendingRequest $request): PendingRequest
    {
        return match ($this->config['custom_auth']) {
            'bearer' => $request->withToken((string) $this->config['api_key']),
            'basic' => $request->withBasicAuth((string) $this->config['api_key'], (string) $this->config['api_secret']),
            default => $request,
        };
    }
}
