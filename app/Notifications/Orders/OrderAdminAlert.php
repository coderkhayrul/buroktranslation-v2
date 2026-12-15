<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Enums\NotificationEvent;
use App\Models\Order;
use App\Services\Pricing\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Short email to the team's notification addresses (Settings -> Notifications). */
class OrderAdminAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order, private readonly NotificationEvent $event) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing('source', 'target');

        return (new MailMessage)
            ->subject("{$this->event->label()}: {$order->number}")
            ->line("{$this->event->label()}: order {$order->number} for {$order->customer_name}.")
            ->line("{$order->service_type->label()} · {$order->pairLabel()} · {$order->quantityLabel()} · ".Money::display($order->total_cents))
            ->action('Open the order', route('admin.orders.show', $order));
    }
}
