<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\AccountType;
use App\Enums\BusinessAccountStatus;
use App\Enums\TeamRole;
use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\BusinessInvitation;
use App\Models\User;
use App\Notifications\Customers\BusinessInvitationSent;
use App\Services\ActivityLog\ActivityLogService;
use App\Services\Pricing\Money;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Business accounts: the company, its rates, Net-30 terms and seats (admin panel),
 * and its team (owner and admins invite, change roles and remove members).
 */
class BusinessAccountService
{
    public const INVITATION_DAYS = 7;

    public const TABS = ['all' => 'All', 'net_terms' => 'Net-30', 'custom_rates' => 'Custom rates', 'suspended' => 'Suspended'];

    public function __construct(private readonly ActivityLogService $activity) {}

    // ------------------------------------------------------------------ admin panel

    /** @param array{q: ?string, tab: string} $filters */
    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        return BusinessAccount::query()
            ->with('owner:id,business_account_id,first_name,last_name,email')
            ->withCount(['members', 'orders'])
            ->withSum('orders as paid_cents', 'paid_cents')
            ->search($filters['q'])
            ->when($filters['tab'] === 'net_terms', fn ($q) => $q->where('net_terms', true))
            ->when($filters['tab'] === 'custom_rates', fn ($q) => $q->where(fn ($r) => $r->whereNotNull('page_rate_cents')->orWhereNotNull('word_rate_micros')))
            ->when($filters['tab'] === 'suspended', fn ($q) => $q->where('status', BusinessAccountStatus::Suspended->value))
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $row = BusinessAccount::query()->toBase()->selectRaw(
            'count(*) as total, sum(case when net_terms = 1 then 1 else 0 end) as net_terms, sum(case when page_rate_cents is not null or word_rate_micros is not null then 1 else 0 end) as custom_rates, sum(case when status = ? then 1 else 0 end) as suspended',
            [BusinessAccountStatus::Suspended->value],
        )->first();

        return ['all' => (int) $row->total, 'net_terms' => (int) $row->net_terms, 'custom_rates' => (int) $row->custom_rates, 'suspended' => (int) $row->suspended];
    }

    /**
     * A new business account owned by an existing customer (who becomes a business customer).
     *
     * @param array<string, mixed> $data validated SaveBusinessAccountRequest data, plus owner_email
     */
    public function create(array $data, Admin $by): BusinessAccount
    {
        $owner = User::query()->where('email', mb_strtolower((string) $data['owner_email']))->first();

        if ($owner === null) {
            throw ValidationException::withMessages(['owner_email' => 'No customer account uses this email. Ask them to sign up first.']);
        }

        if ($owner->business_account_id !== null) {
            throw ValidationException::withMessages(['owner_email' => 'This customer already belongs to a business account.']);
        }

        $account = DB::transaction(function () use ($data, $owner): BusinessAccount {
            $account = new BusinessAccount();
            $this->fill($account, $data);
            $account->save();
            $this->join($account, $owner, TeamRole::Owner);

            return $account;
        });

        $this->activity->admin('business.created', "Created business account {$account->name} owned by {$owner->email}", $account, [], $by);

        return $account;
    }

    /** @param array<string, mixed> $data validated SaveBusinessAccountRequest data */
    public function update(BusinessAccount $account, array $data, Admin $by): BusinessAccount
    {
        $seatsUsed = $account->seatsUsed();

        if ((int) $data['seat_limit'] < $seatsUsed) {
            throw ValidationException::withMessages(['seat_limit' => "The team already uses {$seatsUsed} seats (members and open invitations)."]);
        }

        $this->fill($account, $data);
        $changes = array_keys($account->getDirty());
        $account->save();

        if (in_array('name', $changes, true)) {
            $account->members()->update(['company_name' => $account->name]);
        }

        $this->activity->admin('business.updated', "Updated business account {$account->name}", $account, ['changed' => $changes], $by);

        return $account;
    }

    /** The owner updates the company details shown on invoices (not rates, terms or seats). */
    public function updateCompany(BusinessAccount $account, array $data, User $by): BusinessAccount
    {
        $account->fill(array_intersect_key($data, array_flip(['name', 'billing_email', 'phone', 'tax_id', 'address_line', 'city', 'postal_code', 'country'])));
        $account->billing_email = mb_strtolower($account->billing_email);
        $account->save();
        $account->members()->update(['company_name' => $account->name]);

        $this->activity->security('business.company_updated', "{$by->email} updated the company details of {$account->name}", $account, [], $by);

        return $account;
    }

    // ------------------------------------------------------------------ team

    /** Invite someone by email (sends a new link; an open invitation to the same email is replaced). */
    public function invite(BusinessAccount $account, string $email, TeamRole $role, User $by): BusinessInvitation
    {
        $email = mb_strtolower(trim($email));

        if (! $account->isActive()) {
            throw ValidationException::withMessages(['email' => 'This business account is suspended. Contact us to invite people.']);
        }

        if (! in_array($role, TeamRole::invitable(), true)) {
            throw ValidationException::withMessages(['role' => 'Choose admin or member.']);
        }

        if ($account->members()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'This person is already on the team.']);
        }

        $token = Str::random(48);

        $invitation = DB::transaction(function () use ($account, $email, $role, $by, $token): BusinessInvitation {
            BusinessAccount::query()->lockForUpdate()->findOrFail($account->id); // seats are counted one invite at a time
            $existing = $account->invitations()->where('email', $email)->first();
            $replacesOpenSeat = $existing?->isOpen() === true;

            if (! $replacesOpenSeat && $account->seatsUsed() >= $account->seat_limit) {
                throw ValidationException::withMessages(['email' => "All {$account->seat_limit} seats are in use. Remove someone, or contact us for more seats."]);
            }

            $invitation = $existing ?? new BusinessInvitation(['email' => $email]);
            $invitation->role = $role;
            $invitation->forceFill([
                'business_account_id' => $account->id,
                'token_hash' => hash('sha256', $token),
                'invited_by_user_id' => $by->id,
                'expires_at' => now()->addDays(self::INVITATION_DAYS),
                'accepted_at' => null,
            ])->save();

            return $invitation;
        });

        Notification::route('mail', $email)->notify(new BusinessInvitationSent($invitation, route('account.team.join', $token)));
        $this->activity->security('business.invited', "{$by->email} invited {$email} to {$account->name} as {$role->label()}", $account, [], $by);

        return $invitation;
    }

    public function cancelInvitation(BusinessInvitation $invitation, User $by): void
    {
        $invitation->delete();
        $this->activity->security('business.invitation_cancelled', "{$by->email} cancelled the invitation of {$invitation->email}", $invitation->businessAccount, [], $by);
    }

    public function findInvitation(#[\SensitiveParameter] string $token): ?BusinessInvitation
    {
        return BusinessInvitation::query()->with('businessAccount', 'invitedBy')->where('token_hash', hash('sha256', $token))->first();
    }

    /** The signed-in customer joins with an invitation sent to their own email. */
    public function accept(BusinessInvitation $invitation, User $user): BusinessAccount
    {
        $account = $invitation->businessAccount;

        if ($user->business_account_id === $account->id) {
            return $account; // already joined
        }

        if (! $invitation->isOpen()) {
            throw ValidationException::withMessages(['invitation' => 'This invitation has expired or was already used. Ask for a new one.']);
        }

        if (mb_strtolower($user->email) !== $invitation->email) {
            throw ValidationException::withMessages(['invitation' => "This invitation is for {$invitation->email}. Sign in with that email to join."]);
        }

        if ($user->business_account_id !== null) {
            throw ValidationException::withMessages(['invitation' => 'You already belong to another business account. Leave it first.']);
        }

        if (! $account->isActive()) {
            throw ValidationException::withMessages(['invitation' => 'This business account is suspended.']);
        }

        DB::transaction(function () use ($invitation, $account, $user): void {
            $this->join($account, $user, $invitation->role);
            $invitation->forceFill(['accepted_at' => now()])->save();
        });

        $this->activity->security('business.joined', "{$user->email} joined {$account->name} as {$invitation->role->label()}", $account, [], $user);

        return $account;
    }

    public function changeRole(BusinessAccount $account, User $member, TeamRole $role, User|Admin $by): void
    {
        $this->assertMember($account, $member);

        if ($member->team_role === TeamRole::Owner || ! in_array($role, TeamRole::invitable(), true)) {
            throw ValidationException::withMessages(['role' => "The owner's role can't be changed here."]);
        }

        $member->forceFill(['team_role' => $role])->save();
        $this->activity->security('business.role_changed', "{$member->email} is now {$role->label()} of {$account->name}", $account, [], $by);
    }

    /** Remove a member (or leave the team yourself). Their orders stay with the company. */
    public function removeMember(BusinessAccount $account, User $member, User|Admin $by): void
    {
        $this->assertMember($account, $member);

        if ($member->team_role === TeamRole::Owner) {
            throw ValidationException::withMessages(['member' => "The owner can't be removed. Contact us to transfer the account."]);
        }

        $member->forceFill(['business_account_id' => null, 'team_role' => null, 'account_type' => AccountType::Personal, 'company_name' => null])->save();
        $left = $by instanceof User && $by->is($member);
        $this->activity->security($left ? 'business.left' : 'business.member_removed', $left ? "{$member->email} left {$account->name}" : "Removed {$member->email} from {$account->name}", $account, [], $by);
    }

    // ------------------------------------------------------------------ helpers

    private function join(BusinessAccount $account, User $user, TeamRole $role): void
    {
        $user->forceFill([
            'business_account_id' => $account->id,
            'team_role' => $role,
            'account_type' => AccountType::Business,
            'company_name' => $account->name,
        ])->save();
    }

    private function assertMember(BusinessAccount $account, User $member): void
    {
        if ($member->business_account_id !== $account->id) {
            throw ValidationException::withMessages(['member' => 'This person is not on the team.']);
        }
    }

    /** @param array<string, mixed> $data */
    private function fill(BusinessAccount $account, array $data): void
    {
        $account->fill(array_intersect_key($data, array_flip(['name', 'billing_email', 'phone', 'tax_id', 'address_line', 'city', 'postal_code', 'country'])));
        $account->billing_email = mb_strtolower((string) $account->billing_email);
        $account->forceFill([
            'page_rate_cents' => filled($data['page_rate'] ?? null) ? Money::toCents((string) $data['page_rate']) : null,
            'word_rate_micros' => filled($data['word_rate'] ?? null) ? Money::toMicros((string) $data['word_rate']) : null,
            'net_terms' => (bool) ($data['net_terms'] ?? false),
            'net_terms_days' => (int) ($data['net_terms_days'] ?? 30),
            'seat_limit' => (int) $data['seat_limit'],
            'status' => BusinessAccountStatus::from((string) ($data['status'] ?? BusinessAccountStatus::Active->value)),
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
