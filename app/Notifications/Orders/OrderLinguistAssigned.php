<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Assignment;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the customer a linguist is on their order (template "order.linguist_assigned"). */
class OrderLinguistAssigned extends Notification implements ShouldQueue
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
        $assignment = $this->assignment->loadMissing('order', 'linguist', 'source', 'target');
        $order = $assignment->order;
        $url = route('track', ['order' => $order->number]);
        $data = [
            'name' => $order->customer_name,
            'order_number' => $order->number,
            'linguist_name' => OrderMailFormat::linguistName($assignment->linguist),
            'language_pair' => $assignment->pairLabel(),
        ];

        return app(EmailTemplateService::class)->mailMessage('order.linguist_assigned', $data, $url)
            ?? (new MailMessage)->subject("A linguist is working on order {$order->number}")
                ->line("{$data['linguist_name']} is translating your document ({$data['language_pair']}).")
                ->action('Track your order', $url);
    }
}
