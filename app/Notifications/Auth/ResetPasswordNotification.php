<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Password reset email for any guard; the route name points it at the right portal.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public function __construct(#[\SensitiveParameter] string $token, private readonly string $routeName)
    {
        parent::__construct($token);
    }

    /** Uses the "Password reset" email template when it is active, else Laravel's default text. */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $broker = match (strtok($this->routeName, '.')) {
            'admin' => 'admins',
            'linguist' => 'linguists',
            default => 'users',
        };

        return app(EmailTemplateService::class)->mailMessage('auth.password_reset', [
            'name' => $notifiable->first_name ?? $notifiable->name,
            'expire_minutes' => config("auth.passwords.$broker.expire"),
        ], $url) ?? $this->buildMailMessage($url);
    }

    protected function resetUrl(mixed $notifiable): string
    {
        return url(route($this->routeName, [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));
    }
}
