<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\NotificationEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateNotificationSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.notifications', [
            'values' => $this->settings->group('notifications'),
            'sms' => $this->settings->group('sms'),
            'events' => NotificationEvent::cases(),
        ]);
    }

    public function update(UpdateNotificationSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('notifications', $request->settings(), $request->user('admin'));

        return to_route('admin.settings.notifications.edit')->with('status', $changed ? 'Notification settings saved.' : 'No changes to save.');
    }
}
