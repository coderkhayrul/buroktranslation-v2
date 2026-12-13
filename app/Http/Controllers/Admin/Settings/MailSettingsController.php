<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\SendTestEmailRequest;
use App\Http\Requests\Admin\Settings\UpdateMailSettingsRequest;
use App\Services\Settings\RuntimeConfigLoader;
use App\Services\Settings\SettingService;
use App\Services\Settings\SettingsTestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MailSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        $available = [];
        foreach (array_keys(RuntimeConfigLoader::MAILERS) as $mailer) {
            $available[$mailer] = RuntimeConfigLoader::mailerAvailable($mailer);
        }

        return view('admin.settings.mail', [
            ...$this->settings->formData('mail'),
            'available' => $available,
            'packages' => RuntimeConfigLoader::MAILER_PACKAGES,
        ]);
    }

    public function update(UpdateMailSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('mail', $request->settings(), $request->user('admin'), $request->clearSecrets());

        return to_route('admin.settings.mail.edit')->with('status', $changed ? 'Email settings saved. Send a test to check them.' : 'No changes to save.');
    }

    public function test(SendTestEmailRequest $request, SettingsTestService $tester): RedirectResponse
    {
        $result = $tester->sendEmail($request->validated('test_email'), $request->user('admin'));

        return to_route('admin.settings.mail.edit')
            ->withInput($request->only('test_email'))
            ->with($result['ok'] ? 'status' : 'test_error', $result['message']);
    }
}
