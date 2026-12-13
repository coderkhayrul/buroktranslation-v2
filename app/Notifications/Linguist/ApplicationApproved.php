<?php

declare(strict_types=1);

namespace App\Notifications\Linguist;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Welcome email with a link to choose a password (a linguist password-reset token). */
class ApplicationApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $reference, #[\SensitiveParameter] private readonly string $token) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('linguist.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));
        $data = ['name' => $notifiable->first_name, 'reference' => $this->reference, 'expire_minutes' => config('auth.passwords.linguists.expire')];

        return app(EmailTemplateService::class)->mailMessage('linguist.application_approved', $data, $url)
            ?? (new MailMessage)->subject('Your linguist application is approved')
                ->greeting('Hi '.$notifiable->first_name.',')
                ->line("Your application {$this->reference} is approved. Choose a password to open your linguist portal.")
                ->action('Choose your password', $url);
    }
}
