<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\InviteMemberRequest;
use App\Http\Requests\Account\UpdateCompanyRequest;
use App\Http\Requests\Account\UpdateMemberRoleRequest;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Services\Customers\BusinessAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** A business account's company details and team, from the customer portal. */
class TeamController extends Controller
{
    public function __construct(private readonly BusinessAccountService $accounts) {}

    public function company(UpdateCompanyRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $account = $user->businessAccount;
        abort_if($account === null, 404);
        Gate::forUser($user)->authorize('editCompany', $account);

        $this->accounts->updateCompany($account, $request->validated(), $user);

        return back()->with('status', 'Company details saved. New invoices use them.');
    }

    public function invite(InviteMemberRequest $request): RedirectResponse
    {
        $user = $request->user('web');
        $account = $this->managedAccount($user);
        $this->accounts->invite($account, (string) $request->validated('email'), $request->role(), $user);

        return back()->with('status', 'Invitation sent to '.mb_strtolower((string) $request->validated('email')).'.');
    }

    public function cancelInvitation(Request $request, BusinessInvitation $invitation): RedirectResponse
    {
        $user = $request->user('web');
        $account = $this->managedAccount($user);
        abort_unless($invitation->business_account_id === $account->id, 404);
        $this->accounts->cancelInvitation($invitation, $user);

        return back()->with('status', "The invitation to {$invitation->email} was cancelled.");
    }

    public function role(UpdateMemberRoleRequest $request, User $member): RedirectResponse
    {
        $user = $request->user('web');
        $this->accounts->changeRole($this->managedAccount($user), $member, $request->role(), $user);

        return back()->with('status', "{$member->fullName()} is now {$request->role()->label()}.");
    }

    public function remove(Request $request, User $member): RedirectResponse
    {
        $user = $request->user('web');
        abort_if($member->is($user), 404); // use "Leave the team" instead
        $this->accounts->removeMember($this->managedAccount($user), $member, $user);

        return back()->with('status', "{$member->fullName()} was removed from the team.");
    }

    public function leave(Request $request): RedirectResponse
    {
        $user = $request->user('web');
        $account = $user->businessAccount;
        abort_if($account === null, 404);
        $this->accounts->removeMember($account, $user, $user);

        return to_route('account.profile')->with('status', "You left {$account->name}. Your account is now a personal account.");
    }

    /** The invitation page: shows what joining means, then joins on POST. */
    public function join(Request $request, string $token): View
    {
        $invitation = $this->accounts->findInvitation($token);
        abort_if($invitation === null, 404);

        return view('account.join', ['invitation' => $invitation, 'token' => $token, 'customer' => $request->user('web')]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->accounts->findInvitation($token);
        abort_if($invitation === null, 404);
        $account = $this->accounts->accept($invitation, $request->user('web'));

        return to_route('account.profile')->with('status', "Welcome to {$account->name}. Orders you place now use the company's rates and billing.");
    }

    private function managedAccount(User $user): \App\Models\BusinessAccount
    {
        $account = $user->businessAccount;
        abort_if($account === null, 404);
        Gate::forUser($user)->authorize('manageTeam', $account);

        return $account;
    }
}
