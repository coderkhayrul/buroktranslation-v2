<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateGeneralSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GeneralSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.general', [
            'values' => $this->settings->group('general'),
            'images' => [
                'logo' => $this->settings->imageUrl('general.logo'),
                'logo_light' => $this->settings->imageUrl('general.logo_light'),
                'favicon' => $this->settings->imageUrl('general.favicon'),
            ],
        ]);
    }

    public function update(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('general', $request->settings(), $request->user('admin'), removeImages: $request->removeImages());

        return to_route('admin.settings.general.edit')->with('status', $changed ? 'General settings saved.' : 'No changes to save.');
    }
}
