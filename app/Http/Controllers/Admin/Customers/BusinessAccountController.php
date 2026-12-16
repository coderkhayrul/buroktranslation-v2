<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Customers\BusinessAccountIndexRequest;
use App\Http\Requests\Admin\Customers\SaveBusinessAccountRequest;
use App\Models\BusinessAccount;
use App\Models\User;
use App\Services\Customers\BusinessAccountService;
use App\Services\Settings\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BusinessAccountController extends Controller
{
    public function __construct(private readonly BusinessAccountService $accounts) {}

    public function index(BusinessAccountIndexRequest $request): View
    {
        Gate::forUser($request->user('admin'))->authorize('viewAny', BusinessAccount::class);

        return view('admin.business-accounts.index', [
            'accounts' => $this->accounts->paginate($request->filters()),
            'counts' => $this->accounts->counts(),
            'filters' => $request->filters(),
        ]);
    }

    public function create(Request $request, SettingService $settings): View
    {
        Gate::forUser($request->user('admin'))->authorize('create', BusinessAccount::class);

        return view('admin.business-accounts.form', ['account' => new BusinessAccount(), 'rates' => $settings->group('pricing')]);
    }

    public function store(SaveBusinessAccountRequest $request): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('create', BusinessAccount::class);
        $account = $this->accounts->create($request->validated(), $request->user('admin'));

        return to_route('admin.business-accounts.show', $account)->with('status', "Business account {$account->name} created.");
    }

    public function show(BusinessAccount $businessAccount): View
    {
        Gate::forUser(auth('admin')->user())->authorize('view', $businessAccount);
        $businessAccount->load([
            'members' => fn ($q) => $q->orderByRaw("case team_role when 'owner' then 0 when 'admin' then 1 else 2 end")->orderBy('first_name'),
            'pendingInvitations.invitedBy:id,first_name,last_name',
        ]);

        return view('admin.business-accounts.show', [
            'account' => $businessAccount,
            'orders' => $businessAccount->orders()->with(['source:id,name_en', 'target:id,name_en', 'user:id,first_name,last_name'])->latest()->latest('id')->paginate(10, ['*'], 'orders')->withQueryString(),
            'invoices' => $businessAccount->invoices()->latest('issued_at')->limit(12)->get(),
        ]);
    }

    public function edit(BusinessAccount $businessAccount, SettingService $settings): View
    {
        Gate::forUser(auth('admin')->user())->authorize('manage', $businessAccount);

        return view('admin.business-accounts.form', ['account' => $businessAccount, 'rates' => $settings->group('pricing')]);
    }

    public function update(SaveBusinessAccountRequest $request, BusinessAccount $businessAccount): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $businessAccount);
        $this->accounts->update($businessAccount, $request->validated(), $request->user('admin'));

        return to_route('admin.business-accounts.show', $businessAccount)->with('status', 'Business account saved.');
    }

    public function removeMember(Request $request, BusinessAccount $businessAccount, User $member): RedirectResponse
    {
        Gate::forUser($request->user('admin'))->authorize('manage', $businessAccount);
        $this->accounts->removeMember($businessAccount, $member, $request->user('admin'));

        return back()->with('status', "{$member->email} was removed from the team.");
    }
}
