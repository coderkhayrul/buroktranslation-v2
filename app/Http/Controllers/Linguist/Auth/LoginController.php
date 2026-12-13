<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Linguist;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(private readonly AuthenticationService $auth)
    {
    }

    public function create(): View
    {
        return view('linguist.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $this->auth->attempt('linguist', $request->credentials(), $request->remember(), $request,
            fn (Linguist $linguist): ?string => $linguist->isSuspended() ? __('Your linguist account is suspended. Contact support for details.') : null);

        return redirect()->intended(route('linguist.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->auth->logout($request, 'linguist');

        return redirect()->route('linguist.login');
    }
}
