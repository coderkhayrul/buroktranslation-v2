<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwords)
    {
    }

    public function create(): View
    {
        return view('auth.reset-password');
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $status = $this->passwords->reset('users', $request->resetData());

        return redirect()->route('login')->with('status', $status);
    }
}
