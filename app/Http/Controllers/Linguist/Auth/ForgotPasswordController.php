<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwords)
    {
    }

    public function create(): View
    {
        return view('linguist.auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        return back()->with('status', $this->passwords->sendResetLink('linguists', $request->email()));
    }
}
