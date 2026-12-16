<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\TeamRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Http\Requests\Account\UpdateProfileRequest;
use App\Http\Requests\Account\UpdateShippingRequest;
use App\Models\BusinessAccount;
use App\Services\Account\ProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Profile, shipping address, password and (for business accounts) the company and team. */
class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profile) {}

    public function show(Request $request): View
    {
        $user = $request->user('web');
        $account = ! BusinessAccount::enabled() ? null : $user->businessAccount?->load([
            'members' => fn ($q) => $q->orderByRaw("case team_role when 'owner' then 0 when 'admin' then 1 else 2 end")->orderBy('first_name'),
            'pendingInvitations',
        ]);

        return view('account.profile', [
            'customer' => $user,
            'account' => $account,
            'canManageTeam' => $user->managesTeam(),
            'isOwner' => $user->team_role === TeamRole::Owner,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $this->profile->updateProfile($request->user('web'), $request->validated());

        return back()->with('status', 'Your details are saved.');
    }

    public function shipping(UpdateShippingRequest $request): RedirectResponse
    {
        $this->profile->updateShipping($request->user('web'), $request->validated());

        return back()->with('status', 'Your shipping address is saved.');
    }

    public function password(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $this->profile->updatePassword($user, (string) $request->validated('password'));
        Auth::guard('web')->login($user); // keep this session, with the new remember token
        $request->session()->regenerate();

        return back()->with('status', 'Your password is changed.');
    }
}
