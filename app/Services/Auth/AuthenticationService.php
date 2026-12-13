<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Services\ActivityLog\ActivityLogService;
use Closure;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login and logout for every guard (web, admin, linguist), with per-account lockout
 * and security logging. Guards stay isolated: each call names its guard.
 */
class AuthenticationService
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 300;

    public function __construct(private readonly ActivityLogService $activity)
    {
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @param  (Closure(Authenticatable): (string|null))|null  $denyReason  return a message to refuse an otherwise valid login
     *
     * @throws ValidationException
     */
    public function attempt(string $guard, array $credentials, bool $remember, Request $request, ?Closure $denyReason = null): Authenticatable
    {
        $key = $this->throttleKey($guard, $credentials['email'], $request);
        $this->ensureIsNotLockedOut($guard, $key, $credentials['email'], $request);

        $auth = Auth::guard($guard);
        $user = $auth->getProvider()->retrieveByCredentials(['email' => $credentials['email']]);

        if ($user === null || ! $auth->getProvider()->validateCredentials($user, $credentials)) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            $this->activity->security('login.failed', ucfirst($guard).' login failed for '.$credentials['email'], $user instanceof Model ? $user : null, [
                'guard' => $guard,
                'email' => $credentials['email'],
            ]);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        $reason = $denyReason?->__invoke($user);

        if ($reason !== null) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);
            $this->activity->security('login.blocked', ucfirst($guard).' login refused: '.$reason, $user instanceof Model ? $user : null, ['guard' => $guard], $user instanceof Model ? $user : null);

            throw ValidationException::withMessages(['email' => $reason]);
        }

        RateLimiter::clear($key);
        $auth->login($user, $remember);
        $request->session()->regenerate();

        if ($user instanceof Model) {
            $user->forceFill(['last_login_at' => now(), 'last_login_ip' => $request->ip()])->saveQuietly();
            $this->activity->security('login.succeeded', ucfirst($guard).' signed in', $user, ['guard' => $guard, 'remember' => $remember], $user);
        }

        return $user;
    }

    public function logout(Request $request, string $guard): void
    {
        $user = Auth::guard($guard)->user();

        if ($user instanceof Model) {
            $this->activity->security('logout', ucfirst($guard).' signed out', $user, ['guard' => $guard], $user);
        }

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /** @throws ValidationException */
    private function ensureIsNotLockedOut(string $guard, string $key, string $email, Request $request): void
    {
        if (! RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return;
        }

        event(new Lockout($request));
        $seconds = RateLimiter::availableIn($key);

        $this->activity->security('login.locked_out', ucfirst($guard).' login locked after repeated failures for '.$email, null, [
            'guard' => $guard,
            'email' => $email,
            'retry_after_seconds' => $seconds,
        ]);

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => (int) ceil($seconds / 60)]),
        ]);
    }

    private function throttleKey(string $guard, string $email, Request $request): string
    {
        return 'auth-lock|'.$guard.'|'.Str::transliterate(Str::lower($email)).'|'.$request->ip();
    }
}
