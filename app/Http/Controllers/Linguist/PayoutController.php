<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist;

use App\Enums\PayoutMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Linguist\UpdatePayoutMethodRequest;
use App\Services\Linguist\AssignmentService;
use App\Services\Linguist\LinguistPayoutService;
use App\Services\Linguist\LinguistProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request, LinguistPayoutService $payouts, AssignmentService $assignments): View
    {
        $linguist = $request->user('linguist');

        return view('linguist.payouts.index', [
            'linguist' => $linguist,
            'jobs' => $payouts->ledger($linguist),
            'payouts' => $payouts->forLinguist($linguist),
            'earnings' => $assignments->earnings($linguist),
            'methods' => PayoutMethod::cases(),
        ]);
    }

    public function updateMethod(UpdatePayoutMethodRequest $request, LinguistProfileService $profiles): RedirectResponse
    {
        $profiles->updatePayoutMethod($request->user('linguist'), $request->payoutMethod(), $request->details());

        return to_route('linguist.payouts.index')->withFragment('method')->with('status', 'Payout method saved.');
    }
}
