<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\AdminNotificationType;
use App\Models\Admin;
use App\Models\Role;
use App\Notifications\Admin\AdminAlert;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * The admin topbar bell: records actionable events for every active admin allowed to act on them,
 * and serves each admin their own feed, unread count and read state.
 */
class AdminNotificationService
{
    public const FEED_LIMIT = 10;

    /**
     * Record an event for the admins who can act on it. Sent after the surrounding transaction commits,
     * and never breaks the customer / linguist action that triggered it.
     *
     * @param  string  $message  Plain text with ":strong" where $strong appears in bold.
     */
    public function notify(AdminNotificationType $type, string $message, string $strong, string $url): void
    {
        DB::afterCommit(function () use ($type, $message, $strong, $url): void {
            try {
                $admins = $this->recipients($type);

                if ($admins->isNotEmpty()) {
                    Notification::sendNow($admins, new AdminAlert($type, $message, $strong, $url));
                }
            } catch (Throwable $e) {
                Log::warning('Admin notification could not be recorded.', ['type' => $type->value, 'error' => $e->getMessage()]);
            }
        });
    }

    /**
     * The latest entries and the exact unread count: two indexed queries, no relations to load.
     *
     * @return array{unread: int, items: Collection<int, DatabaseNotification>}
     */
    public function feed(Admin $admin, int $limit = self::FEED_LIMIT): array
    {
        return [
            'unread' => $admin->unreadNotifications()->count(),
            'items' => $admin->notifications()->latest()->latest('id')->limit($limit)->get(),
        ];
    }

    /** Mark one of this admin's own entries read (404 for anyone else's). */
    public function markRead(Admin $admin, string $id): DatabaseNotification
    {
        /** @var DatabaseNotification $notification */
        $notification = $admin->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return $notification;
    }

    /** @return int how many were marked */
    public function markAllRead(Admin $admin): int
    {
        return $admin->unreadNotifications()->update(['read_at' => now()]);
    }

    /** @return Collection<int, Admin> */
    private function recipients(AdminNotificationType $type): Collection
    {
        $permission = $type->permission()->value;

        return Admin::query()
            ->active()
            ->whereHas('role', fn (Builder $role) => $role
                ->where('slug', Role::SUPER_ADMIN)
                ->orWhereHas('permissions', fn (Builder $p) => $p->where('slug', $permission)))
            ->get(['id']);
    }
}
