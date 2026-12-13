<?php

declare(strict_types=1);

namespace App\Notifications\Auth;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    /** Uses the "Confirm email address" template when it is active, else Laravel's default text. */
    public function toMail($notifiable): MailMessage
    {
        $url = $this->verificationUrl($notifiable);

        return app(EmailTemplateService::class)->mailMessage('auth.verify_email', [
            'name' => $notifiable->first_name ?? $notifiable->name,
        ], $url) ?? $this->buildMailMessage($url);
    }
}
