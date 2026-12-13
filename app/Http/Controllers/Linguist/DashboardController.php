<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist;

use App\Enums\LinguistStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        return view('linguist.dashboard', ['linguist' => $request->user('linguist')]);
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
