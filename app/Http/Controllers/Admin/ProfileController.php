<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Profile\LogoutOtherSessionsRequest;
use App\Http\Requests\Admin\Profile\UpdateAdminPasswordRequest;
use App\Http\Requests\Admin\Profile\UpdateAdminProfileRequest;
use App\Services\Admin\AdminProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Topbar → My profile and Account settings: always the signed-in admin's own account (no id in the URL). */
class ProfileController extends Controller
{
    public function __construct(private readonly AdminProfileService $profiles) {}

    public function show(Request $request): View
    {
        $admin = $request->user('admin')->load('role:id,name,slug');

        return view('admin.profile.show', ['admin' => $admin, ...$this->profiles->overview($admin)]);
    }

    public function settings(Request $request): View
    {
        return view('admin.profile.settings', [
            'admin' => $request->user('admin')->load('role:id,name,slug'),
            'timezones' => timezone_identifiers_list(),
            'siteTimezone' => (string) config('app.site_display_timezone', config('app.display_timezone', 'UTC')),
        ]);
    }

    public function updateProfile(UpdateAdminProfileRequest $request): RedirectResponse
    {
        $this->profiles->updateProfile($request->user('admin'), $request->profile(), $request->file('avatar'), $request->boolean('remove_avatar'));

        return to_route('admin.account.settings')->with('status', 'Profile saved.');
    }

    public function updatePassword(UpdateAdminPasswordRequest $request): RedirectResponse
    {
        $this->profiles->updatePassword($request->user('admin'), (string) $request->validated('password'));

        return redirect()->to(route('admin.account.settings').'#security')->with('status', 'Password changed. Your other browsers have been signed out.');
    }

    public function logoutOtherSessions(LogoutOtherSessionsRequest $request): RedirectResponse
    {
        $this->profiles->logoutOtherSessions($request->user('admin'), (string) $request->validated('current_password'));

        return redirect()->to(route('admin.account.settings').'#security')->with('status', 'Signed out of your other browsers.');
    }
}
