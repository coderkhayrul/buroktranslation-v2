<?php

declare(strict_types=1);

namespace App\Notifications\Orders;

use App\Models\Order;
use App\Services\Mail\EmailTemplateService;
use App\Services\Pricing\Money;
use App\Services\Settings\SettingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Order confirmation to the customer (template "order.placed"). */
class OrderPlaced extends Notification implements ShouldQueue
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
        $order = $this->order;
        $url = route('track', ['order' => $order->number]);
        $data = [
            'name' => $order->customer_name,
            'order_number' => $order->number,
            'order_total' => Money::display($order->total_cents),
            'delivery_date' => OrderMailFormat::date($order->due_at) ?? 'within the delivery time you chose, once payment arrives',
            'support_phone' => (string) app(SettingService::class)->get('general.support_phone'),
        ];

        return app(EmailTemplateService::class)->mailMessage('order.placed', $data, $url)
            ?? (new MailMessage)->subject("Order {$order->number} confirmed")
                ->line("Thanks for your order. Order: {$order->number}. Total: {$data['order_total']}.")
                ->action('Track your order', $url);
    }
}
