<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Services\ActivityLog\ActivityLogService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Forgot / reset password for any broker (users, admins, linguists).
 */
class PasswordResetService
{
    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    /**
     * Sends a reset link. The reply is the same whether or not the email exists,
     * so the form cannot be used to discover accounts.
     *
     * @throws ValidationException when the broker throttles repeat requests
     */
    public function sendResetLink(string $broker, string $email): string
    {
        $status = Password::broker($broker)->sendResetLink(['email' => $email]);

        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        $this->activity->security('password.reset_requested', 'Password reset requested ('.$broker.') for '.$email, null, [
            'broker' => $broker,
            'email' => $email,
            'account_found' => $status === Password::RESET_LINK_SENT,
        ]);

        return __('If an account exists for that email, a reset link is on its way.');
    }

    /**
     * @param  array{token: string, email: string, password: string, password_confirmation: string}  $data
     *
     * @throws ValidationException
     */
    public function reset(string $broker, array $data): string
    {
        $status = Password::broker($broker)->reset($data, function (CanResetPassword $user, string $password) use ($broker): void {
            /** @var Model&CanResetPassword $user */
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));

            $this->activity->security('password.reset_completed', 'Password changed with a reset link ('.$broker.')', $user, ['broker' => $broker], $user);
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return __($status);
    }
}
