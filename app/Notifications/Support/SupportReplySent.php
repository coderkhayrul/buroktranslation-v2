<?php

declare(strict_types=1);

namespace App\Notifications\Support;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The team's reply to a support ticket or a contact-form inquiry (queued). */
class SupportReplySent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $subject,
        private readonly string $name,
        private readonly string $body,
        private readonly ?string $reference = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject(($this->reference ? "[{$this->reference}] " : '').'Re: '.$this->subject)
            ->greeting("Hi {$this->name},");

        foreach (preg_split('/\R{2,}/', trim($this->body)) ?: [] as $paragraph) {
            $mail->line($paragraph); // plain text: MailMessage escapes it
        }

        return $mail->salutation('— '.config('app.name').' support');
    }
}
