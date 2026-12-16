<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Notifications\AdminNotificationFeedRequest;
use App\Http\Requests\Admin\Notifications\MarkAdminNotificationReadRequest;
use App\Http\Resources\AdminNotificationResource;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/** The topbar bell: feed (JSON), open one entry, mark everything read. Each admin sees only their own. */
class NotificationController extends Controller
{
    public function __construct(private readonly AdminNotificationService $notifications) {}

    public function index(AdminNotificationFeedRequest $request): JsonResponse
    {
        $feed = $this->notifications->feed($request->user('admin'), $request->limit());

        return response()->json([
            'unread' => $feed['unread'],
            'items' => AdminNotificationResource::collection($feed['items'])->resolve($request),
        ]);
    }

    /** JSON for the bell (the script then opens the URL); a plain form post is redirected straight there. */
    public function read(MarkAdminNotificationReadRequest $request, string $notification): JsonResponse|RedirectResponse
    {
        $admin = $request->user('admin');
        $url = (string) ($this->notifications->markRead($admin, $notification)->data['url'] ?? '');
        $url = $url !== '' && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? $url : route('admin.dashboard', absolute: false);

        if (! $request->expectsJson()) {
            return redirect($url);
        }

        return response()->json(['url' => $url, 'unread' => $admin->unreadNotifications()->count()]);
    }

    public function readAll(MarkAdminNotificationReadRequest $request): JsonResponse
    {
        $this->notifications->markAllRead($request->user('admin'));

        return response()->json(['unread' => 0, 'message' => 'All notifications marked as read.']);
    }
}
