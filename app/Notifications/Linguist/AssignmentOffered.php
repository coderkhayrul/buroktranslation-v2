<?php

declare(strict_types=1);

namespace App\Notifications\Linguist;

use App\Models\Assignment;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "New assignment" email; sent when Settings -> Notifications allows it. */
class AssignmentOffered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Assignment $assignment) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $assignment = $this->assignment->loadMissing('order', 'source', 'target');
        $url = route('linguist.assignments.show', $assignment);
        $data = [
            'name' => $notifiable->first_name,
            'order_number' => $assignment->order->number,
            'language_pair' => $assignment->pairLabel(),
            'due_date' => $assignment->due_at->timezone((string) config('app.display_timezone', 'UTC'))->format('M j, Y g:i A T'),
        ];

        return app(EmailTemplateService::class)->mailMessage('linguist.assigned', $data, $url)
            ?? (new MailMessage)->subject('New assignment: '.$data['order_number'])
                ->line("You've been assigned order {$data['order_number']} ({$data['language_pair']}). Due: {$data['due_date']}")
                ->action('Open assignment', $url);
    }
}
