<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\PaymentGateway;
use App\Services\Payments\InvalidWebhookSignature;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /webhooks/payments/{stripe|paypal}. The signature is checked before anything is read.
 * Errors other than a bad signature return 500 so the gateway retries later.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentService $payments): JsonResponse
    {
        try {
            $applied = $payments->handleWebhook(PaymentGateway::from($gateway), $request);
        } catch (InvalidWebhookSignature $e) {
            Log::warning('Rejected a payment webhook.', ['gateway' => $gateway, 'reason' => $e->getMessage(), 'ip' => $request->ip()]);

            return response()->json(['received' => false], 400);
        }

        return response()->json(['received' => true, 'duplicate' => ! $applied]);
    }
}
