<?php

declare(strict_types=1);

namespace App\Http\Controllers\Linguist;

use App\Http\Controllers\Controller;
use App\Http\Requests\Linguist\UpdateAvailabilityRequest;
use App\Http\Requests\Linguist\UpdateLinguistProfileRequest;
use App\Models\Language;
use App\Services\Linguist\LinguistProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly LinguistProfileService $profiles) {}

    public function edit(Request $request): View
    {
        $linguist = $request->user('linguist')->load('languagePairs');

        return view('linguist.profile.edit', [
            'linguist' => $linguist,
            'languages' => Language::query()->where('is_active', true)->orderBy('name_en')->get(['id', 'name_en']),
            'load' => $this->profiles->weeklyLoad($linguist),
        ]);
    }

    public function update(UpdateLinguistProfileRequest $request): RedirectResponse
    {
        $this->profiles->selfUpdate($request->user('linguist'), $request->profileData());

        return to_route('linguist.profile.edit')->with('status', 'Profile saved.');
    }

    public function availability(UpdateAvailabilityRequest $request): RedirectResponse
    {
        $available = $request->boolean('is_available');
        $this->profiles->setAvailability($request->user('linguist'), $available);

        return back()->with('status', $available ? 'You are available for new work.' : 'You are away. We won\'t send new offers.');
    }
}
