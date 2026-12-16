<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\NotificationEvent;
use App\Jobs\SendSmsMessage;
use App\Models\Assignment;
use App\Models\Order;
use App\Notifications\Orders\OrderAdminAlert;
use App\Notifications\Orders\OrderDelivered;
use App\Notifications\Orders\OrderLinguistAssigned;
use App\Notifications\Orders\OrderMailFormat;
use App\Notifications\Orders\OrderPlaced;
use App\Services\Settings\SettingService;
use App\Services\Sms\SmsManager;
use Illuminate\Support\Facades\Notification;

/**
 * Emails and texts for order events. Everything is queued. Who gets what:
 * - Settings -> Notifications switches each customer / admin email on or off;
 * - Settings -> SMS switches each event's text on or off;
 * - the customer's own choices on the tracking page (notify_email for progress emails, notify_sms for texts).
 * The order confirmation is always sent when its setting is on: it is the customer's receipt.
 */
class OrderNotifier
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly SmsManager $sms,
    ) {}

    public function placed(Order $order): void
    {
        $event = NotificationEvent::OrderPlaced;

        if ($this->on($event, 'customer')) {
            Notification::route('mail', $order->customer_email)->notify(new OrderPlaced($order));
        }

        $this->alertAdmins($order, $event);
        $this->text($order, $event, "{$this->site()}: order {$order->number} confirmed. Track it at ".route('track', ['order' => $order->number]));
    }

    public function linguistAssigned(Assignment $assignment): void
    {
        $order = $assignment->order;
        $event = NotificationEvent::LinguistAssigned;

        if ($order->notify_email && $this->on($event, 'customer')) {
            Notification::route('mail', $order->customer_email)->notify(new OrderLinguistAssigned($assignment));
        }

        $this->alertAdmins($order, $event);
        $this->text($order, $event, "{$this->site()}: ".OrderMailFormat::linguistName($assignment->linguist)." is translating order {$order->number}.");
    }

    public function delivered(Order $order): void
    {
        $event = NotificationEvent::OrderDelivered;

        if ($order->notify_email && $this->on($event, 'customer')) {
            Notification::route('mail', $order->customer_email)->notify(new OrderDelivered($order));
        }

        $this->alertAdmins($order, $event);
        $this->text($order, $event, "{$this->site()}: your translation for order {$order->number} is ready. Download it at ".route('track', ['order' => $order->number]));
    }

    private function alertAdmins(Order $order, NotificationEvent $event): void
    {
        $recipients = $this->adminRecipients();

        if ($recipients !== [] && $this->on($event, 'admin')) {
            Notification::route('mail', $recipients)->notify(new OrderAdminAlert($order, $event));
        }
    }

    private function text(Order $order, NotificationEvent $event, string $body): void
    {
        if ($order->notify_sms && filled($order->customer_phone) && $this->sms->enabledFor($event)) {
            SendSmsMessage::dispatch((string) $order->customer_phone, $body);
        }
    }

    private function on(NotificationEvent $event, string $audience): bool
    {
        return (bool) $this->settings->get("notifications.{$event->value}_{$audience}_email");
    }

    /** @return list<string> */
    /** A customer asked for changes from their account: the team decides whether to start a revision. */
    public function revisionRequested(Order $order, string $request): void
    {
        $recipients = $this->adminRecipients();

        if ($recipients !== []) {
            Notification::route('mail', $recipients)->notify(new \App\Notifications\Orders\CustomerRevisionRequested($order, $request));
        }
    }

    private function adminRecipients(): array
    {
        return array_values(array_filter(preg_split('/[\s,;]+/', (string) $this->settings->get('notifications.admin_recipients')) ?: []));
    }

    private function site(): string
    {
        return (string) ($this->settings->get('general.site_name') ?: config('app.name'));
    }
}
