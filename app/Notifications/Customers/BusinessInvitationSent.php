<?php

declare(strict_types=1);

namespace App\Notifications\Customers;

use App\Models\BusinessInvitation;
use App\Notifications\Orders\OrderMailFormat;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invites someone to a business account (template "business.invitation"). Sent on demand to the invited email. */
class BusinessInvitationSent extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param string $url the private link; the token in it is stored only as a hash */
    public function __construct(private readonly BusinessInvitation $invitation, #[\SensitiveParameter] private readonly string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'inviter_name' => $this->invitation->invitedBy?->fullName() ?? $this->invitation->businessAccount->name,
            'company' => $this->invitation->businessAccount->name,
            'role' => mb_strtolower($this->invitation->role->label()),
            'expires_at' => OrderMailFormat::date($this->invitation->expires_at),
        ];

        return app(EmailTemplateService::class)->mailMessage('business.invitation', $data, $this->url)
            ?? (new MailMessage)->subject("Join {$data['company']}")
                ->line("{$data['inviter_name']} invited you to join {$data['company']} as {$data['role']}.")
                ->action('Join the team', $this->url);
    }
}
