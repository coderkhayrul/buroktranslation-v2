<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist;

use App\Enums\LinguistStatus;
use App\Http\Controllers\Controller;
use App\Services\Linguist\AssignmentService;
use App\Services\Linguist\LinguistProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, AssignmentService $assignments, LinguistProfileService $profiles): View
    {
        $linguist = $request->user('linguist');

        return view('linguist.dashboard', [
            'linguist' => $linguist,
            'active' => $assignments->activeFor($linguist, 8),
            'counts' => $assignments->counts($linguist),
            'load' => $profiles->weeklyLoad($linguist),
            'earnings' => $assignments->earnings($linguist),
        ]);
    }

    /** Status page for applications still under review. */
    public function pending(Request $request): View|RedirectResponse
    {
        $linguist = $request->user('linguist');

        if ($linguist->status !== LinguistStatus::Pending) {
            return redirect()->route('linguist.dashboard');
        }

        return view('linguist.pending', ['linguist' => $linguist]);
    }
}
