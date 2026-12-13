<?php

declare(strict_types=1);

namespace App\Notifications\Linguist;

use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to an applicant (by email address; they have no account). */
class ApplicationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly string $name, private readonly string $reference) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return app(EmailTemplateService::class)->mailMessage('linguist.application_rejected', [
            'name' => $this->name, 'reference' => $this->reference,
        ]) ?? (new MailMessage)->subject('Your linguist application')
            ->greeting('Hi '.$this->name.',')
            ->line("Thank you for applying. After reviewing application {$this->reference}, we can't offer you work right now.");
    }
}
