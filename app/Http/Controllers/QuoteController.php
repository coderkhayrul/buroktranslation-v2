<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\QuoteRequest;
use App\Http\Resources\QuoteResource;
use App\Services\Pricing\PricingService;

/** POST /quote: the server's price for the website's live calculators (JSON); a business customer sees their own rates. */
class QuoteController extends Controller
{
    public function __invoke(QuoteRequest $request, PricingService $pricing): QuoteResource
    {
        return new QuoteResource($pricing->quote($request->toInput()->withBusinessRates($request->user('web')?->businessAccount)));
    }
}
