<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateTrackingSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrackingSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.tracking', [
            'tracking' => $this->settings->group('tracking'),
            'seo' => $this->settings->group('seo'),
            'ogImage' => $this->settings->imageUrl('seo.og_image'),
            'robotsOptions' => UpdateTrackingSettingsRequest::ROBOTS,
        ]);
    }

    public function update(UpdateTrackingSettingsRequest $request): RedirectResponse
    {
        $admin = $request->user('admin');

        $changed = [
            ...$this->settings->update('tracking', $request->settings(), $admin),
            ...$this->settings->update('seo', $request->seoSettings(), $admin, removeImages: $request->removeSeoImages()),
        ];

        return to_route('admin.settings.tracking.edit')->with('status', $changed ? 'Tracking and SEO settings saved.' : 'No changes to save.');
    }
}
