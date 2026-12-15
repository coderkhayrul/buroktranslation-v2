<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Order;
use App\Services\Mail\EmailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Your translation is ready" to the customer (template "order.delivered"). Files are downloaded from the tracking page. */
class OrderDelivered extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Order $order) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('track', ['order' => $this->order->number]);
        $data = ['name' => $this->order->customer_name, 'order_number' => $this->order->number];

        return app(EmailTemplateService::class)->mailMessage('order.delivered', $data, $url)
            ?? (new MailMessage)->subject("Your translation for order {$this->order->number} is ready")
                ->line('Your translation is finished and ready to download.')
                ->action('Download translation', $url);
    }
}
