<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Services\Support\ContactMessageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Receives the website contact form (send the X-CSRF-TOKEN header for AJAX). */
class ContactController extends Controller
{
    public function __construct(private readonly ContactMessageService $messages) {}

    public function store(StoreContactMessageRequest $request): JsonResponse|RedirectResponse
    {
        $this->messages->receive($request->messageData(), $request->ip());
        $text = 'Thanks! We received your message and will reply within one business day.';

        return $request->wantsJson()
            ? response()->json(['message' => $text], 201)
            : back()->with('status', $text);
    }
}
