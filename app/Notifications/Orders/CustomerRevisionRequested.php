<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the team's notification addresses that a customer asked for changes to a delivered order. */
class CustomerRevisionRequested extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order, private readonly string $request) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Revision requested: {$this->order->number}")
            ->line("{$this->order->customer_name} asked for changes to order {$this->order->number}:")
            ->line($this->request)
            ->action('Open the order', route('admin.orders.show', $this->order))
            ->line('Start the revision from the order page when you have checked the request.');
    }
}
