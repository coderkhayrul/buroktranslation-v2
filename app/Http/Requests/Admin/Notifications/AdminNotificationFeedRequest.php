<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Notifications;

use App\Services\Admin\AdminNotificationService;
use Illuminate\Foundation\Http\FormRequest;

/** GET /admin/notifications: the signed-in admin's own feed. */
class AdminNotificationFeedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['limit' => ['nullable', 'integer', 'min:1', 'max:30']];
    }

    public function limit(): int
    {
        return (int) ($this->validated('limit') ?? AdminNotificationService::FEED_LIMIT);
    }
}
