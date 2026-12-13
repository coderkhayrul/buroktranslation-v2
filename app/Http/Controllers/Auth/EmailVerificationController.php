<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        return $request->user('web')->hasVerifiedEmail()
            ? redirect()->intended(route('account.dashboard'))
            : view('auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request, ActivityLogService $activity): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();
            $activity->security('customer.email_verified', 'Customer confirmed their email address', $request->user(), [], $request->user());
        }

        return redirect()->intended(route('account.dashboard', ['verified' => 1]));
    }

    public function send(Request $request): RedirectResponse
    {
        if ($request->user('web')->hasVerifiedEmail()) {
            return redirect()->intended(route('account.dashboard'));
        }

        $request->user('web')->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
