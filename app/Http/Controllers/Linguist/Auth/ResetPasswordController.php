<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\StaffResetPasswordRequest;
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
        return view('linguist.auth.reset-password');
    }

    public function store(StaffResetPasswordRequest $request): RedirectResponse
    {
        $status = $this->passwords->reset('linguists', $request->resetData());

        return redirect()->route('linguist.login')->with('status', $status);
    }
}
