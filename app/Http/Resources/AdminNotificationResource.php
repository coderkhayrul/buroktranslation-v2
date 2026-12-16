<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\AdminNotificationType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;

/**
 * One topbar bell entry, the same for the first render (Blade) and the AJAX feed (admin.js).
 *
 * @mixin DatabaseNotification
 */
class AdminNotificationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $type = AdminNotificationType::tryFrom((string) $this->type);
        $message = (string) ($this->data['message'] ?? '');
        $strong = (string) ($this->data['strong'] ?? '');
        $hasStrong = $strong !== '' && str_contains($message, ':strong');

        return [
            'id' => $this->id,
            'icon' => $type?->icon() ?? 'fa-bell',
            'tone' => $type?->tone() ?? '',
            // Plain-text pieces; the bold middle part is escaped like the rest when rendered.
            'before' => $hasStrong ? Str::before($message, ':strong') : $message,
            'strong' => $hasStrong ? $strong : '',
            'after' => $hasStrong ? Str::after($message, ':strong') : '',
            'url' => (string) ($this->data['url'] ?? ''),
            'read_url' => route('admin.notifications.read', $this->id),
            'unread' => $this->read_at === null,
            'time' => $this->created_at?->diffForHumans() ?? '',
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
