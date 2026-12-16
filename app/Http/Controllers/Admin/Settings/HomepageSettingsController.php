<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateHomepageSettingsRequest;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Settings -> Homepage: the hero at the top of the homepage. */
class HomepageSettingsController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function edit(): View
    {
        return view('admin.settings.homepage', [
            'values' => $this->settings->group('homepage'),
            'defaults' => $this->settings->defaults('homepage'),
            'heroImage' => $this->settings->imageUrl('homepage.hero_image'),
            'icons' => UpdateHomepageSettingsRequest::TRUST_ICONS,
        ]);
    }

    public function update(UpdateHomepageSettingsRequest $request): RedirectResponse
    {
        $changed = $this->settings->update('homepage', $request->settings(), $request->user('admin'), removeImages: $request->removeImages());

        return to_route('admin.settings.homepage.edit')->with('status', $changed ? 'Homepage hero saved.' : 'No changes to save.');
    }
}
