<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Enums\NotificationEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\SendTestSmsRequest;
use App\Http\Requests\Admin\Settings\UpdateSmsSettingsRequest;
use App\Services\Settings\SettingService;
use App\Services\Settings\SettingsTestService;
use App\Services\Sms\SmsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SmsSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(SmsManager $sms): View
    {
        return view('admin.settings.sms', [
            ...$this->settings->formData('sms'),
            'drivers' => $sms->driverLabels(),
            'events' => NotificationEvent::cases(),
        ]);
    }

    public function update(UpdateSmsSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('sms', $request->settings(), $request->user('admin'), $request->clearSecrets());

        return to_route('admin.settings.sms.edit')->with('status', $changed ? 'SMS settings saved.' : 'No changes to save.');
    }

    public function test(SendTestSmsRequest $request, SettingsTestService $tester): RedirectResponse
    {
        $result = $tester->sendSms($request->validated('test_phone'), $request->user('admin'));

        return to_route('admin.settings.sms.edit')
            ->withInput($request->only('test_phone'))
            ->with($result['ok'] ? 'status' : 'test_error', $result['message']);
    }
}
