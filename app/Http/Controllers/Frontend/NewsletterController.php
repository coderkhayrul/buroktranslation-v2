<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubscribeNewsletterRequest;
use App\Services\Newsletter\NewsletterService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** Newsletter sign-up (JSON for the footer and blog AJAX forms; send the X-CSRF-TOKEN header). */
class NewsletterController extends Controller
{
    public function __construct(private readonly NewsletterService $newsletter) {}

    public function store(SubscribeNewsletterRequest $request): JsonResponse|RedirectResponse
    {
        $this->newsletter->subscribe((string) $request->validated('email'), (string) ($request->validated('source') ?: 'footer'), $request->ip());
        $text = "You're subscribed. Look out for our next monthly email.";

        return $request->wantsJson()
            ? response()->json(['message' => $text])
            : back()->with('status', $text);
    }
}
