<?php

declare(strict_types=1);

namespace App\Notifications\Admin;

use App\Enums\AdminNotificationType;
use Illuminate\Notifications\Notification;

/**
 * One topbar bell entry. Database channel only, written straight away (one small insert per admin)
 * so it shows up without waiting for a queue worker; emails and SMS stay on the queue.
 */
class AdminAlert extends Notification
{
    /** @param string $message Plain text with ":strong" where $strong is shown in bold. */
    public function __construct(
        public readonly AdminNotificationType $alert,
        public readonly string $message,
        public readonly string $strong,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->alert->value;
    }

    /** @return array{message: string, strong: string, url: string} */
    public function toDatabase(object $notifiable): array
    {
        return ['message' => $this->message, 'strong' => $this->strong, 'url' => $this->url];
    }
}
