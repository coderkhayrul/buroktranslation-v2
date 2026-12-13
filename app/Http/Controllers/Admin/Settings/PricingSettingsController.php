<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdatePricingSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PricingSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.pricing', ['values' => $this->settings->group('pricing')]);
    }

    public function update(UpdatePricingSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('pricing', $request->settings(), $request->user('admin'));

        return to_route('admin.settings.pricing.edit')->with('status', $changed ? 'Prices saved. New quotes use them straight away.' : 'No changes to save.');
    }
}
